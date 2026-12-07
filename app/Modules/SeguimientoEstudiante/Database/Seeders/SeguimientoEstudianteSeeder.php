<?php

namespace App\Modules\SeguimientoEstudiante\Database\Seeders;

use App\Shared\Database\Seeders\TrayectoriaDemo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos, catálogos y datos de demostración de Seguimiento al Estudiante. Idempotente.
 *
 *   php artisan db:seed --class="App\Modules\SeguimientoEstudiante\Database\Seeders\SeguimientoEstudianteSeeder"
 *
 * Requiere la base académica (PortalBaseSeeder): estudiantes, docentes y el período 2026-II.
 * Según docs/modulos/seguimiento-estudiante/DATOS_Y_ACCESOS.md el módulo resuelve el acceso con
 * permisos Spatie, la identidad con seguimiento_estudiante.identidad_cuenta y el ámbito con
 * coordinacion_ambito, secretaria_ambito y tutor_habilitado. Este seeder carga las tres cosas.
 */
final class SeguimientoEstudianteSeeder extends Seeder
{
    /** @var array<string, list<string>> rol => permisos */
    private const PERMISOS = [
        'director_escuela' => [
            'seguimiento-estudiante.view', 'seguimiento-estudiante.tutoria.view', 'seguimiento-estudiante.tutoria.asignar',
            'seguimiento-estudiante.tutoria.causas.gestionar', 'seguimiento-estudiante.tutoria.programar',
            'seguimiento-estudiante.plan-general.publicar', 'seguimiento-estudiante.plan-tutoria.revisar',
            'seguimiento-estudiante.nivelacion.documentos', 'seguimiento-estudiante.nivelacion.materiales.gestionar',
            'seguimiento-estudiante.alerta.view', 'seguimiento-estudiante.continuidad.view',
        ],
        'secretaria' => [
            'seguimiento-estudiante.view', 'seguimiento-estudiante.secretaria.lotes', 'seguimiento-estudiante.secretaria.prevalidar',
        ],
        'profesor' => [
            'seguimiento-estudiante.view', 'seguimiento-estudiante.tutoria.view', 'seguimiento-estudiante.tutoria.programar',
            'seguimiento-estudiante.plan-tutoria.editar', 'seguimiento-estudiante.nivelacion.documentos',
            'seguimiento-estudiante.nivelacion.materiales.gestionar', 'seguimiento-estudiante.alerta.view',
        ],
        'alumno' => ['seguimiento-estudiante.view', 'seguimiento-estudiante.solicitud.create'],
    ];

    private const TIPOS_ATENCION = ['Tutoría', 'Consejería académica', 'Atención grupal', 'Orientación psicopedagógica'];

    private const MOTIVOS = [
        'Rendimiento académico', 'Asistencia irregular', 'Situación personal o familiar',
        'Adaptación a la vida universitaria', 'Orientación vocacional', 'Dificultad económica',
    ];

    private const DIMENSIONES = [
        ['MAT', 'Matemática básica'], ['COM', 'Comprensión y redacción'],
        ['RAZ', 'Razonamiento lógico'], ['DIG', 'Competencias digitales'],
    ];

    /** @var list<array{string,string,string,float,string}> código, descripción, operador, umbral, riesgo */
    private const PARAMETROS_SAT = [
        ['PROMEDIO_BAJO', 'Promedio ponderado del período menor a 11', '<', 11, 'Alto'],
        ['CREDITOS_DESAPROBADOS', 'Dos o más cursos desaprobados en el período (6 créditos o más)', '>=', 6, 'Medio'],
        ['PROMEDIO_EN_RIESGO', 'Promedio ponderado del período menor a 12.5', '<', 12.5, 'Bajo'],
    ];

    /** Perfil de ingreso por código universitario: [puntaje, colegio, tipo, MAT, COM, RAZ, DIG]. */
    private const PERFILES = [
        '2026010001' => [14.2, 'I.E. Santa Rosa de Lima', 'Público', 58, 71, 63, 80],
        '2026010002' => [16.8, 'I.E. Particular San Agustín', 'Privado', 82, 77, 85, 88],
        '2026010003' => [12.1, 'I.E. José Faustino Sánchez Carrión', 'Público', 41, 55, 48, 62],
        '2026010004' => [15.0, 'I.E. Nuestra Señora de la Merced', 'Público', 70, 74, 68, 72],
        '2026010005' => [11.4, 'I.E. Pedro Ruiz Gallo', 'Público', 35, 52, 44, 57],
        '2026010006' => [17.3, 'I.E. Particular Trener', 'Privado', 88, 80, 90, 92],
        '2026010007' => [13.5, 'I.E. Antenor Orrego', 'Público', 54, 63, 59, 66],
        '2026010008' => [14.9, 'I.E. Santa Ana', 'Público', 66, 72, 70, 75],
        '2026010009' => [10.8, 'I.E. Politécnico Víctor Raúl Haya de la Torre', 'Público', 31, 48, 40, 51],
        '2026010010' => [15.7, 'I.E. Particular Cristo Rey', 'Privado', 74, 79, 76, 83],
        '2026010011' => [12.9, 'I.E. San Juan', 'Público', 49, 61, 53, 64],
        '2026010012' => [13.8, 'I.E. Mariscal Castilla', 'Público', 57, 66, 61, 69],
    ];

    /** Tutor de cada grupo de estudiantes (de cuatro en cuatro). */
    private const TUTORES = ['DOC-DEMO', 'DOC-003', 'DOC-004'];

    private int $escuela;

    private int $periodo;

    public function run(): void
    {
        $this->escuela = (int) DB::table('core.escuela_profesional')->where('codigo', 'EP-INF')->value('id_escuela');
        $this->periodo = (int) DB::table('core.periodo_academico')->where('codigo', '2026-II')->value('id_periodo');
        if ($this->escuela === 0 || $this->periodo === 0 || ! DB::table('core.estudiante')->where('codigo_universitario', '2026010001')->exists()) {
            throw new RuntimeException('Falta la base académica. Ejecuta antes PortalBaseSeeder (o PortalSeeder).');
        }

        $this->permisos();
        $this->catalogos();
        $this->identidades();
        $this->ambitos();
        $this->estudiantes();
        $this->tutorias();
        $this->nivelacion();

        $this->command?->info('Seguimiento al Estudiante: permisos por rol, catálogos, identidades, ámbitos, 12 perfiles de ingreso, 12 asignaciones de tutor, 3 solicitudes de tutoría y un programa de nivelación.');
    }

    private function permisos(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISOS as $rol => $permisos) {
            $role = Role::findOrCreate($rol, 'web');
            foreach ($permisos as $permiso) {
                Permission::findOrCreate($permiso, 'web');
            }
            $role->givePermissionTo($permisos);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function catalogos(): void
    {
        foreach (self::TIPOS_ATENCION as $nombre) {
            DB::table('seguimiento_estudiante.tipo_atencion')->updateOrInsert(['nombre' => $nombre]);
        }
        foreach (self::MOTIVOS as $nombre) {
            DB::table('seguimiento_estudiante.motivo_atencion')->updateOrInsert(['nombre' => $nombre]);
        }
        foreach (self::DIMENSIONES as [$codigo, $nombre]) {
            DB::table('seguimiento_estudiante.dimension_brecha')->updateOrInsert(['codigo' => $codigo], ['nombre' => $nombre]);
        }
        foreach (self::PARAMETROS_SAT as [$codigo, $descripcion, $operador, $umbral, $riesgo]) {
            DB::table('seguimiento_estudiante.parametro_sat')->updateOrInsert(['codigo' => $codigo], [
                'descripcion' => $descripcion, 'operador' => $operador, 'umbral' => $umbral, 'nivel_riesgo' => $riesgo, 'activo' => true,
            ]);
        }
    }

    /** Vincula cada cuenta del portal con su persona (identidad_cuenta). */
    private function identidades(): void
    {
        $cuentas = DB::table('users')->join('seguridad.usuario as u', DB::raw('lower(u.correo_institucional)'), '=', DB::raw('lower(users.email)'))
            ->get(['users.id', 'u.id_persona']);
        foreach ($cuentas as $cuenta) {
            DB::table('seguimiento_estudiante.identidad_cuenta')->updateOrInsert(['id_usuario' => $cuenta->id], ['id_persona' => $cuenta->id_persona]);
        }
    }

    private function ambitos(): void
    {
        $director = $this->personaDe('director@portal.local');
        $secretaria = $this->personaDe('secretaria@portal.local');
        DB::table('seguimiento_estudiante.coordinacion_ambito')->updateOrInsert(
            ['id_persona' => $director, 'id_escuela' => $this->escuela, 'id_periodo' => $this->periodo],
        );
        DB::table('seguimiento_estudiante.secretaria_ambito')->updateOrInsert(
            ['id_persona' => $secretaria, 'id_escuela' => $this->escuela, 'id_periodo' => $this->periodo],
        );
        foreach (self::TUTORES as $codigo) {
            DB::table('seguimiento_estudiante.tutor_habilitado')->updateOrInsert(
                ['id_docente' => $this->docente($codigo), 'id_escuela' => $this->escuela, 'id_periodo' => $this->periodo],
            );
        }
    }

    /** Perfil de ingreso, brechas, situación académica, alertas del SAT y asignación de tutor. */
    private function estudiantes(): void
    {
        $dimensiones = DB::table('seguimiento_estudiante.dimension_brecha')->pluck('id_dimension', 'codigo');
        $previo = (int) DB::table('core.periodo_academico')->where('codigo', '2026-I')->value('id_periodo');
        $asignador = (int) DB::table('users')->where('email', 'director@portal.local')->value('id');
        $parametros = DB::table('seguimiento_estudiante.parametro_sat')->pluck('id_parametro', 'codigo');
        $orden = 0;

        foreach (self::PERFILES as $codigo => [$puntaje, $colegio, $tipo, $mat, $com, $raz, $dig]) {
            $estudiante = $this->estudiante($codigo);
            DB::table('seguimiento_estudiante.perfil_ingreso')->updateOrInsert(['id_estudiante' => $estudiante], [
                'puntaje_ingreso' => $puntaje, 'colegio_procedencia' => $colegio, 'tipo_colegio' => $tipo, 'fecha_evaluacion' => '2026-03-20',
            ]);
            $perfil = DB::table('seguimiento_estudiante.perfil_ingreso')->where('id_estudiante', $estudiante)->value('id_perfil');
            foreach (['MAT' => $mat, 'COM' => $com, 'RAZ' => $raz, 'DIG' => $dig] as $dimension => $valor) {
                DB::table('seguimiento_estudiante.brecha_ingreso')->updateOrInsert(
                    ['id_perfil' => $perfil, 'id_dimension' => $dimensiones[$dimension]],
                    ['puntaje' => $valor, 'nivel' => $valor < 50 ? 'Crítico' : ($valor < 65 ? 'Moderado' : 'Adecuado')],
                );
            }

            ['promedio' => $promedio, 'aprobados' => $aprobados, 'desaprobados' => $desaprobados, 'condicion' => $condicion] = TrayectoriaDemo::situacion($codigo);
            DB::table('seguimiento_estudiante.situacion_academica')->updateOrInsert(['id_estudiante' => $estudiante, 'id_periodo' => $previo], [
                'promedio_ponderado' => $promedio, 'creditos_aprobados' => $aprobados, 'creditos_desaprobados' => $desaprobados, 'condicion' => $condicion,
            ]);

            if ($promedio < 11) {
                DB::table('seguimiento_estudiante.alerta_sat')->updateOrInsert(
                    ['id_estudiante' => $estudiante, 'id_periodo' => $previo, 'id_parametro' => $parametros['PROMEDIO_BAJO']],
                    ['valor_detectado' => $promedio, 'estado' => 'Abierta'],
                );
            }

            DB::table('seguimiento_estudiante.tutor_asignacion')->updateOrInsert(
                ['id_estudiante' => $estudiante, 'id_docente' => $this->docente(self::TUTORES[intdiv($orden, 4)]), 'id_periodo' => $this->periodo, 'tipo' => 'Tutoria'],
                ['estado' => 'Activa', 'fecha_asignacion' => '2026-08-24', 'fecha_inicio' => '2026-08-24', 'id_usuario_asignador' => $asignador, 'motivo' => 'Asignación inicial del período'],
            );
            $orden++;
        }
    }

    /** Tres solicitudes de tutoría en distinto estado: pendiente, programada y atendida. */
    private function tutorias(): void
    {
        $tipo = (int) DB::table('seguimiento_estudiante.tipo_atencion')->where('nombre', 'Tutoría')->value('id_tipo_atencion');
        $motivo = (int) DB::table('seguimiento_estudiante.motivo_atencion')->where('nombre', 'Rendimiento académico')->value('id_motivo');
        $tutor = $this->usuarioId('profesor@portal.local');

        $this->solicitud('2026010001', 'Pendiente', 'Necesito orientación para organizar mis cursos de matemática.', 'demo-solicitud-1');

        $programada = $this->solicitud('2026010002', 'Programada', 'Quisiera revisar mi plan de estudios del próximo semestre.', 'demo-solicitud-2');
        $asignacion = $this->asignacion('2026010002');
        $fecha = now('America/Lima')->addDays(5)->setTime(10, 0);
        if (! DB::table('seguimiento_estudiante.atencion')->where('id_solicitud', $programada)->exists()) {
            $atencion = DB::table('seguimiento_estudiante.atencion')->insertGetId([
                'id_asignacion' => $asignacion, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $programada,
                'fecha_hora' => $fecha->toIso8601String(), 'modalidad' => 'PRESENCIAL', 'duracion_minutos' => 30, 'lugar' => 'Oficina de tutoría, Pabellón A',
            ], 'id_atencion');
            DB::table('seguimiento_estudiante.atencion_evento')->insert([
                'id_atencion' => $atencion, 'id_usuario' => $tutor, 'tipo' => 'programacion', 'fecha_programada' => $fecha->toIso8601String(),
                'modalidad' => 'PRESENCIAL', 'duracion_minutos' => 30, 'lugar' => 'Oficina de tutoría, Pabellón A', 'motivo' => 'Cita acordada con el estudiante.',
            ]);
        }

        $atendida = $this->solicitud('2026010003', 'Atendida', 'Mis notas bajaron y quiero un plan de recuperación.', 'demo-solicitud-3');
        $asignacion = $this->asignacion('2026010003');
        if (! DB::table('seguimiento_estudiante.atencion')->where('id_solicitud', $atendida)->exists()) {
            $pasada = now('America/Lima')->subDays(7)->setTime(11, 0);
            $atencion = DB::table('seguimiento_estudiante.atencion')->insertGetId([
                'id_asignacion' => $asignacion, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $atendida,
                'fecha_hora' => $pasada->toIso8601String(), 'modalidad' => 'VIRTUAL', 'duracion_minutos' => 45, 'lugar' => 'Google Meet',
                'actividad' => 'Revisión de calificaciones y hábitos de estudio.', 'acuerdos' => 'Asistir a las asesorías de cálculo cada semana.',
                'observaciones' => 'El estudiante muestra disposición para mejorar.', 'resultado' => 'Atendida',
            ], 'id_atencion');
            DB::table('seguimiento_estudiante.atencion_evento')->insert([
                'id_atencion' => $atencion, 'id_usuario' => $tutor, 'tipo' => 'programacion', 'fecha_programada' => $pasada->toIso8601String(),
                'modalidad' => 'VIRTUAL', 'duracion_minutos' => 45, 'lugar' => 'Google Meet', 'motivo' => 'Cita acordada con el estudiante.',
            ]);
            DB::table('seguimiento_estudiante.atencion_sesion_revision')->insert([
                'id_atencion' => $atencion, 'version' => 2, 'id_usuario' => $tutor, 'estado' => 'Atendida',
                'actividad' => 'Revisión de calificaciones y hábitos de estudio.', 'acuerdos' => 'Asistir a las asesorías de cálculo cada semana.',
                'observaciones' => 'El estudiante muestra disposición para mejorar.',
            ]);
            DB::table('seguimiento_estudiante.atencion_participante')->insert([
                ['id_atencion' => $atencion, 'id_persona' => $this->personaEstudiante('2026010003'), 'papel' => 'Estudiante', 'asistio' => true],
                ['id_atencion' => $atencion, 'id_persona' => $this->personaDe('profesor@portal.local'), 'papel' => 'Tutor', 'asistio' => true],
            ]);
            DB::table('seguimiento_estudiante.atencion_compromiso')->insert([
                'id_atencion' => $atencion, 'descripcion' => 'Asistir a las asesorías de cálculo cada semana.', 'fecha_limite' => now()->addDays(30)->toDateString(), 'origen_sesion' => true,
            ]);
            DB::table('seguimiento_estudiante.atencion_motivo')->insert(['id_atencion' => $atencion, 'id_motivo' => $motivo]);
            DB::table('seguimiento_estudiante.solicitud_estudiante')->where('id_solicitud', $atendida)->update(['version' => 3]);
        }
    }

    /** Programa de nivelación en la dimensión de matemática, con un grupo, sesiones, asistencia y notas. */
    private function nivelacion(): void
    {
        $dimension = (int) DB::table('seguimiento_estudiante.dimension_brecha')->where('codigo', 'MAT')->value('id_dimension');
        DB::table('seguimiento_estudiante.programa_nivelacion')->updateOrInsert(
            ['id_periodo' => $this->periodo, 'id_dimension' => $dimension, 'nombre' => 'Nivelación en matemática básica'],
            [
                'descripcion' => 'Refuerzo de álgebra y aritmética para estudiantes con brecha de ingreso.',
                'fecha_inicio' => '2026-09-07', 'fecha_fin' => '2026-11-27', 'estado' => 'En curso', 'id_escuela' => $this->escuela,
                'publicado_en' => '2026-09-01 08:00:00-05',
            ],
        );
        $programa = (int) DB::table('seguimiento_estudiante.programa_nivelacion')->where('nombre', 'Nivelación en matemática básica')->value('id_programa');

        DB::table('seguimiento_estudiante.nivelacion_grupo')->updateOrInsert(
            ['id_programa' => $programa, 'codigo' => 'G1'], ['id_docente' => $this->docente('DOC-DEMO'), 'capacidad' => 25],
        );
        $grupo = (int) DB::table('seguimiento_estudiante.nivelacion_grupo')->where('id_programa', $programa)->where('codigo', 'G1')->value('id_grupo');

        $criterios = [];
        foreach ([['Práctica calificada', 40], ['Examen final', 60]] as [$nombre, $peso]) {
            DB::table('seguimiento_estudiante.nivelacion_criterio_evaluacion')->updateOrInsert(['id_programa' => $programa, 'nombre' => $nombre], ['peso' => $peso]);
            $criterios[] = (int) DB::table('seguimiento_estudiante.nivelacion_criterio_evaluacion')->where('id_programa', $programa)->where('nombre', $nombre)->value('id_criterio');
        }

        $sesiones = [];
        foreach ([['2026-09-08', 'Operaciones con números reales'], ['2026-09-15', 'Ecuaciones lineales y cuadráticas'], ['2026-09-22', 'Funciones y gráficas']] as [$fecha, $tema]) {
            DB::table('seguimiento_estudiante.nivelacion_sesion')->updateOrInsert(['id_grupo' => $grupo, 'fecha' => $fecha], [
                'tema' => $tema, 'id_ambiente' => DB::table('core.ambiente')->where('codigo', 'AUL-101')->value('id_ambiente'),
            ]);
            $sesiones[] = (int) DB::table('seguimiento_estudiante.nivelacion_sesion')->where('id_grupo', $grupo)->where('fecha', $fecha)->value('id_sesion');
        }

        foreach (['2026010003', '2026010005', '2026010009'] as $indice => $codigo) {
            DB::table('seguimiento_estudiante.nivelacion_participante')->updateOrInsert(
                ['id_grupo' => $grupo, 'id_estudiante' => $this->estudiante($codigo)], ['estado' => 'Inscrito'],
            );
            $participante = (int) DB::table('seguimiento_estudiante.nivelacion_participante')->where('id_grupo', $grupo)->where('id_estudiante', $this->estudiante($codigo))->value('id_participante');
            foreach ($sesiones as $posicion => $sesion) {
                DB::table('seguimiento_estudiante.nivelacion_asistencia')->updateOrInsert(
                    ['id_sesion' => $sesion, 'id_participante' => $participante], ['estado' => ($indice + $posicion) % 4 === 3 ? 'Falta' : 'Presente'],
                );
            }
            foreach ($criterios as $posicion => $criterio) {
                DB::table('seguimiento_estudiante.nivelacion_calificacion')->updateOrInsert(
                    ['id_participante' => $participante, 'id_criterio' => $criterio], ['nota' => 10 + $indice * 2 + $posicion, 'publicada_en' => '2026-10-05 09:00:00-05'],
                );
            }
        }
    }

    private function solicitud(string $codigo, string $estado, string $descripcion, string $semilla): int
    {
        $clave = Uuid::uuid5(Uuid::NAMESPACE_DNS, $semilla)->toString();
        $existente = DB::table('seguimiento_estudiante.solicitud_estudiante')
            ->where('id_estudiante', $this->estudiante($codigo))->where('tipo', 'Tutoria')->where('id_periodo', $this->periodo)->value('id_solicitud');
        if ($existente !== null) {
            return (int) $existente;
        }

        return (int) DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => $this->estudiante($codigo), 'id_periodo' => $this->periodo, 'tipo' => 'Tutoria', 'clave_envio' => $clave,
            'asunto' => 'Solicitud de tutoría', 'descripcion' => $descripcion, 'estado' => $estado, 'version' => 1,
        ], 'id_solicitud');
    }

    private function asignacion(string $codigo): int
    {
        return (int) DB::table('seguimiento_estudiante.tutor_asignacion')
            ->where('id_estudiante', $this->estudiante($codigo))->where('id_periodo', $this->periodo)->where('tipo', 'Tutoria')->value('id_asignacion');
    }

    private function estudiante(string $codigo): int
    {
        return (int) DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_estudiante');
    }

    private function docente(string $codigo): int
    {
        return (int) DB::table('core.docente')->where('codigo_docente', $codigo)->value('id_docente');
    }

    private function personaEstudiante(string $codigo): int
    {
        return (int) DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_persona');
    }

    private function personaDe(string $correo): int
    {
        return (int) DB::table('seguridad.usuario')->where('correo_institucional', $correo)->value('id_persona');
    }

    private function usuarioId(string $correo): int
    {
        return (int) DB::table('users')->where('email', $correo)->value('id');
    }
}
