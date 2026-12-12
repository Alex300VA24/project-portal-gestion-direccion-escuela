<?php

namespace App\Modules\GestionHorarios\Database\Seeders;

use App\Modules\GestionHorarios\Services\CalendarioCpSat60;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos, catálogos y datos de demostración de Gestión de Horarios. Idempotente.
 *
 *   php artisan db:seed --class="App\Modules\GestionHorarios\Database\Seeders\GestionHorariosSeeder"
 *
 * Requiere la base académica (PortalBaseSeeder). Carga:
 *  - el catálogo de restricciones y su aplicación global;
 *  - la grilla de bloques horarios de 2026-II y 2027-I;
 *  - la oferta de 2026-II (regular, ofertada) y de 2027-I (planificada);
 *  - las actividades de cada sección de 2026-II con su docente y su ambiente;
 *  - la declaración de disponibilidad del Profesor Demo y un bloqueo de laboratorio;
 *  - dos aperturas de repetición en 2027-I;
 *  - dos versiones del horario de 2026-II: la v1 publicada, que recorre todas las transiciones con su
 *    validación, y la v2 en revisión, con la revisión pendiente.
 *
 * Alcance: solo las tablas que crean las 20 migraciones del módulo. Las tablas de demanda y de
 * oferta por sección (demanda_instantanea, oferta_seccion) no existen todavía; ver
 * docs/observaciones-integracion-horarios.md. La generación con el motor CP-SAT queda fuera.
 */
final class GestionHorariosSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const PERMISOS = [
        'director_escuela' => ['gestion-horarios.view'],
        'secretaria' => ['gestion-horarios.view'],
        'profesor' => ['gestion-horarios.view'],
    ];

    /** [código, nombre, descripción, tipo, severidad] */
    private const RESTRICCIONES = [
        ['R-CRUCE-DOCENTE', 'Sin cruce de docente', 'Un docente no puede dictar dos actividades al mismo tiempo.', 'CRUCE_DOCENTE', 'DURA'],
        ['R-CRUCE-AMBIENTE', 'Sin cruce de ambiente', 'Un ambiente no puede alojar dos actividades al mismo tiempo.', 'CRUCE_AMBIENTE', 'DURA'],
        ['R-CAPACIDAD', 'Capacidad suficiente', 'El ambiente debe tener capacidad para la sección completa.', 'CAPACIDAD_INSUFICIENTE', 'DURA'],
        ['R-DISPONIBILIDAD', 'Dentro de la disponibilidad', 'La actividad se programa dentro de la disponibilidad declarada del docente.', 'FUERA_DISPONIBILIDAD', 'DURA'],
        ['R-BLOQUEO', 'Ambiente sin bloqueo', 'No se programan actividades en un ambiente bloqueado.', 'AMBIENTE_BLOQUEADO', 'DURA'],
        ['R-HORAS', 'Horas completas', 'Cada sección completa las horas semanales de su curso.', 'HORAS_INCOMPLETAS', 'DURA'],
    ];

    /** Bloques de clase: [nombre, inicio, fin]. */
    private const BLOQUES = [
        ['Bloque 1', '08:00', '09:40'], ['Bloque 2', '09:50', '11:30'], ['Bloque 3', '11:40', '13:20'],
        ['Bloque 4', '14:00', '15:40'], ['Bloque 5', '15:50', '17:30'], ['Bloque 6', '17:40', '19:20'],
    ];

    private const DIAS = ['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES'];

    private int $periodo;

    private int $siguiente;

    public function run(): void
    {
        $this->periodo = (int) DB::table('core.periodo_academico')->where('codigo', '2026-II')->value('id_periodo');
        $this->siguiente = (int) DB::table('core.periodo_academico')->where('codigo', '2027-I')->value('id_periodo');
        $director = (int) DB::table('seguridad.usuario')->where('correo_institucional', 'director@portal.local')->value('id_usuario');
        $secretaria = (int) DB::table('seguridad.usuario')->where('correo_institucional', 'secretaria@portal.local')->value('id_usuario');
        $profesor = (int) DB::table('seguridad.usuario')->where('correo_institucional', 'profesor@portal.local')->value('id_usuario');
        if ($this->periodo === 0 || $director === 0 || DB::table('core.ambiente')->count() === 0) {
            throw new RuntimeException('Falta la base académica. Ejecuta antes PortalBaseSeeder (o PortalSeeder).');
        }

        $this->permisos();
        $this->restricciones();
        foreach ([$this->periodo, $this->siguiente] as $periodo) {
            $this->bloques($periodo);
        }
        $this->oferta();
        $actividades = $this->actividades();
        $this->disponibilidad($profesor, $secretaria);
        $this->bloqueo($secretaria);
        $this->aperturas($secretaria, $director);
        $this->horarios($actividades, $director);

        $this->command?->info('Gestión de Horarios: permisos, 6 restricciones, bloques académicos, oferta de 2 períodos, '.count($actividades).' actividades con docente, disponibilidad del Profesor Demo, un bloqueo, 2 aperturas y 2 versiones de horario (v1 publicada, v2 en revisión).');
    }

    private function permisos(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISOS as $rol => $permisos) {
            foreach ($permisos as $permiso) {
                Permission::findOrCreate($permiso, 'web');
            }
            Role::findOrCreate($rol, 'web')->givePermissionTo($permisos);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function restricciones(): void
    {
        foreach (self::RESTRICCIONES as [$codigo, $nombre, $descripcion, $tipo, $severidad]) {
            DB::table('gestion_horarios.restriccion')->updateOrInsert(
                ['codigo' => $codigo], ['nombre' => $nombre, 'descripcion' => $descripcion, 'tipo' => $tipo, 'severidad' => $severidad, 'activa' => true],
            );
            $id = (int) DB::table('gestion_horarios.restriccion')->where('codigo', $codigo)->value('id_restriccion');
            DB::table('gestion_horarios.detalle_restriccion')->updateOrInsert(
                ['id_restriccion' => $id, 'ambito' => 'GLOBAL'], ['prioridad' => $severidad === 'DURA' ? 1 : 2],
            );
        }
    }

    private function bloques(int $periodo): void
    {
        // No mezclar grillas ni modificar los intervalos de periodos existentes.
        if (DB::table('gestion_horarios.bloque_horario')->where('id_periodo', $periodo)->exists()) {
            return;
        }
        if ($periodo === $this->siguiente && $periodo !== $this->periodo) {
            DB::table('gestion_horarios.bloque_horario')->insert(array_map(fn ($b) => $b + ['id_periodo' => $periodo], CalendarioCpSat60::bloques()));
            if (DB::getSchemaBuilder()->hasTable('gestion_horarios.calendario_periodo')) {
                DB::table('gestion_horarios.calendario_periodo')->insertOrIgnore(['id_periodo' => $periodo, 'configuracion' => json_encode(CalendarioCpSat60::configuracion(), JSON_THROW_ON_ERROR), 'version' => 1]);
            }
            return;
        }
        // El escenario histórico de demostración conserva su grilla y sesiones de 100 minutos.
        foreach (self::BLOQUES as $orden => [$nombre, $inicio, $fin]) {
            DB::table('gestion_horarios.bloque_horario')->updateOrInsert(
                ['id_periodo' => $periodo, 'hora_inicio' => $inicio], ['nombre' => $nombre, 'hora_fin' => $fin, 'orden' => $orden + 1],
            );
        }
    }

    /** Oferta regular de 2026-II (la de sus secciones) y planificada de 2027-I (ciclos impares). */
    private function oferta(): void
    {
        $dictados = DB::table('core.seccion')->where('id_periodo', $this->periodo)->pluck('id_curso_plan')->unique();
        foreach ($dictados as $cursoPlan) {
            DB::table('gestion_horarios.oferta_curso')->updateOrInsert(
                ['id_periodo' => $this->periodo, 'id_curso_plan' => $cursoPlan, 'tipo_oferta' => 'REGULAR'], ['docentes_minimos' => 1, 'estado' => 'OFERTADA'],
            );
        }
        $impares = DB::table('core.curso_plan as cp')->join('core.plan_estudios as p', 'p.id_plan', '=', 'cp.id_plan')
            ->where('p.codigo', 'PLAN-INF-2020')->whereIn('cp.ciclo', [1, 3])->pluck('cp.id_curso_plan');
        foreach ($impares as $cursoPlan) {
            DB::table('gestion_horarios.oferta_curso')->updateOrInsert(
                ['id_periodo' => $this->siguiente, 'id_curso_plan' => $cursoPlan, 'tipo_oferta' => 'REGULAR'], ['docentes_minimos' => 1, 'estado' => 'PLANIFICADA'],
            );
        }
    }

    /**
     * Dos actividades por sección de 2026-II (teoría y práctica), cada una en una franja distinta de
     * la semana, de modo que no haya cruces. Devuelve los ids de actividad en orden estable.
     *
     * @return list<int>
     */
    private function actividades(): array
    {
        $franjas = [];
        foreach (self::BLOQUES as [, $inicio, $fin]) {
            foreach (self::DIAS as $dia) {
                $franjas[] = [$dia, $inicio, $fin];
            }
        }
        $aulas = DB::table('core.ambiente')->where('tipo', 'AULA')->orderBy('codigo')->pluck('id_ambiente')->all();
        $secciones = DB::table('core.seccion')->where('id_periodo', $this->periodo)->whereNotNull('id_docente_responsable')
            ->orderBy('id_seccion')->get(['id_seccion', 'id_docente_responsable']);

        $ids = [];
        $posicion = 0;
        foreach ($secciones as $seccion) {
            foreach (['TEORIA', 'PRACTICA'] as $tipo) {
                [$dia, $inicio, $fin] = $franjas[$posicion % count($franjas)];
                DB::table('gestion_horarios.actividad_academica')->updateOrInsert(
                    ['id_seccion' => $seccion->id_seccion, 'tipo_actividad' => $tipo],
                    ['dia_semana' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'minutos_sesion' => 100],
                );
                $actividad = (int) DB::table('gestion_horarios.actividad_academica')
                    ->where('id_seccion', $seccion->id_seccion)->where('tipo_actividad', $tipo)->value('id_actividad');
                DB::table('gestion_horarios.asignacion_docente')->updateOrInsert(
                    ['id_actividad' => $actividad, 'id_docente' => $seccion->id_docente_responsable], ['estado' => 'CONFIRMADA'],
                );
                $ids[] = [$actividad, $aulas[$posicion % count($aulas)]];
                $posicion++;
            }
        }
        $this->ambientes = array_column($ids, 1, 0);

        return array_column($ids, 0);
    }

    /** @var array<int, int> ambiente propuesto por actividad */
    private array $ambientes = [];

    /** El Profesor Demo declara disponibilidad en las mañanas; el Docente 003 queda pendiente. */
    private function disponibilidad(int $profesor, int $secretaria): void
    {
        $docente = (int) DB::table('core.docente')->where('codigo_docente', 'DOC-DEMO')->value('id_docente');
        DB::table('gestion_horarios.declaracion_disponibilidad')->updateOrInsert(
            ['id_periodo' => $this->siguiente, 'id_docente' => $docente],
            ['estado' => 'PRESENTADA', 'tratamiento_regular' => 'FLEXIBLE', 'presentado_en' => now(), 'id_registrado_por' => $profesor, 'observacion' => 'Prefiero las mañanas.'],
        );
        $declaracion = (int) DB::table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $this->siguiente)->where('id_docente', $docente)->value('id_declaracion');
        $bloques = DB::table('gestion_horarios.bloque_horario')->where('id_periodo', $this->siguiente)->where('orden', '<=', 3)->pluck('id_bloque');
        foreach (self::DIAS as $dia) {
            foreach ($bloques as $bloque) {
                DB::table('gestion_horarios.disponibilidad_docente')->updateOrInsert(
                    ['id_periodo' => $this->siguiente, 'id_docente' => $docente, 'dia_semana' => $dia, 'id_bloque' => $bloque], ['id_declaracion' => $declaracion],
                );
            }
        }

        DB::table('gestion_horarios.declaracion_disponibilidad')->updateOrInsert(
            ['id_periodo' => $this->siguiente, 'id_docente' => DB::table('core.docente')->where('codigo_docente', 'DOC-003')->value('id_docente')],
            ['estado' => 'PENDIENTE', 'tratamiento_regular' => 'FLEXIBLE', 'id_registrado_por' => $secretaria],
        );
    }

    private function bloqueo(int $secretaria): void
    {
        DB::table('gestion_horarios.ambiente_bloqueo')->updateOrInsert(
            ['id_ambiente' => DB::table('core.ambiente')->where('codigo', 'LAB-02')->value('id_ambiente'), 'id_periodo' => $this->siguiente, 'fecha_inicio' => '2027-03-15'],
            ['fecha_fin' => '2027-03-26', 'motivo' => 'Mantenimiento de los equipos de cómputo.', 'id_registrado_por' => $secretaria],
        );
    }

    private function aperturas(int $secretaria, int $director): void
    {
        $plan = DB::table('core.plan_estudios')->where('codigo', 'PLAN-INF-2020')->value('id_plan');
        $curso = fn (string $codigo) => DB::table('core.curso_plan as cp')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('cp.id_plan', $plan)->where('c.codigo', $codigo)->value('cp.id_curso_plan');

        // La solicitud es inmutable (período, curso, solicitante y fecha): si ya existe no se toca.
        $aperturas = [
            ['INF-103', ['estado' => 'SOLICITADA', 'observacion' => 'Cuatro estudiantes desaprobaron el curso en 2026-I.']],
            ['MAT-101', ['estado' => 'AUTORIZADA', 'autorizado_por' => $director, 'solicitado_en' => now()->subDays(6), 'resuelto_en' => now()->subDays(2),
                'observacion' => 'Autorizada por la alta demanda de repetición.']],
        ];
        foreach ($aperturas as [$codigo, $datos]) {
            $existe = DB::table('gestion_horarios.apertura_repeticion')->where('id_periodo', $this->siguiente)->where('id_curso_plan', $curso($codigo))->exists();
            if (! $existe) {
                DB::table('gestion_horarios.apertura_repeticion')->insert($datos + ['id_periodo' => $this->siguiente, 'id_curso_plan' => $curso($codigo), 'solicitado_por' => $secretaria]);
            }
        }
    }

    /**
     * @param  list<int>  $actividades
     */
    private function horarios(array $actividades, int $director): void
    {
        $this->horario(1, 'PUBLICADO', $actividades, $director);
        $this->horario(2, 'EN_REVISION', $actividades, $director);
    }

    /**
     * Crea el horario recorriendo las transiciones que exige la base: la validación solo se registra
     * con el contenido ya cargado, porque su huella depende de él.
     *
     * @param  list<int>  $actividades
     */
    private function horario(int $version, string $final, array $actividades, int $director): void
    {
        if (DB::table('gestion_horarios.horario')->where('id_periodo', $this->periodo)->where('ambito', 'GENERAL')->where('version', $version)->exists()) {
            return;
        }

        DB::transaction(function () use ($version, $final, $actividades, $director): void {
            $horario = DB::table('gestion_horarios.horario')->insertGetId([
                'id_periodo' => $this->periodo, 'ambito' => 'GENERAL', 'version' => $version, 'estado' => 'BORRADOR', 'id_creado_por' => $director,
            ], 'id_horario');
            foreach ($actividades as $actividad) {
                DB::table('gestion_horarios.detalle_horario')->insert([
                    'id_horario' => $horario, 'id_actividad' => $actividad, 'id_ambiente' => $this->ambientes[$actividad],
                ]);
            }
            $estado = fn (string $nuevo, array $extra = []) => DB::table('gestion_horarios.horario')->where('id_horario', $horario)->update(['estado' => $nuevo] + $extra);

            $estado('GENERADO');
            DB::table('gestion_horarios.validacion_horario')->insert([
                'id_horario' => $horario, 'resultado' => 'VALIDA', 'id_validado_por' => $director, 'version_reglas' => 'demo-1',
                'huella_propuesta' => str_repeat('0', 32), 'observacion' => 'Sin conflictos duros ni blandos.',
            ]);
            $estado('VALIDADO');
            $estado('EN_REVISION');

            if ($final === 'EN_REVISION') {
                DB::table('gestion_horarios.horario_revision')->insert([
                    'id_horario' => $horario, 'numero_revision' => 1, 'estado' => 'PENDIENTE', 'id_revisor' => $director,
                ]);

                return;
            }

            DB::table('gestion_horarios.horario_revision')->insert([
                'id_horario' => $horario, 'numero_revision' => 1, 'estado' => 'APROBADA', 'id_revisor' => $director,
                'revisado_en' => now(), 'observacion' => 'Aprobado por la Dirección de Escuela.',
            ]);
            $estado('APROBADO', ['id_aprobado_por' => $director]);
            $estado('PUBLICADO');
        });
    }
}
