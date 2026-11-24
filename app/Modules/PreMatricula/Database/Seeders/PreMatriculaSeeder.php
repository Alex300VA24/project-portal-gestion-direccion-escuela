<?php

namespace App\Modules\PreMatricula\Database\Seeders;

use App\Modules\PreMatricula\Models\CronogramaPrematricula;
use App\Modules\PreMatricula\Models\DetalleSolicitud;
use App\Modules\PreMatricula\Models\SolicitudPrematricula;
use App\Modules\PreMatricula\Services\RegistroRevision;
use App\Modules\PreMatricula\Services\RevalidacionPrematricula;
use App\Shared\Database\Seeders\TrayectoriaDemo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos y datos de demostración de Pre Matrícula. Idempotente.
 *
 *   php artisan db:seed --class="App\Modules\PreMatricula\Database\Seeders\PreMatriculaSeeder"
 *
 * Requiere la base académica (PortalBaseSeeder). Carga:
 *  - la ventana ordinaria de prematrícula del período 2027-I, abierta desde hace tres días y por
 *    veinticinco más, de modo que el Alumno Demo pueda iniciar su solicitud al ingresar;
 *  - los resultados oficiales (historial académico) de 2026-I y 2026-II, que alimentan la
 *    elegibilidad por prerrequisitos;
 *  - cinco solicitudes ya registradas, con su constancia PDF, y una en borrador, para que la
 *    coordinación vea registros, demanda por curso y validaciones.
 *
 * El Alumno Demo (2026010001) queda sin solicitud a propósito: es quien recorre el flujo completo.
 */
final class PreMatriculaSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const PERMISOS = [
        'director_escuela' => ['pre-matricula.view'],
        'secretaria' => ['pre-matricula.view'],
        'alumno' => ['pre-matricula.view'],
    ];

    /** Estudiantes con prematrícula registrada y los cursos del tercer ciclo que eligen. */
    private const REGISTRADAS = [
        '2026010002' => ['INF-301', 'INF-302', 'INF-303'],
        '2026010004' => ['INF-301', 'INF-304', 'ING-301'],
        '2026010006' => ['INF-301', 'INF-302', 'INF-304', 'INF-303'],
        '2026010008' => ['INF-302', 'INF-303', 'ING-301'],
        '2026010010' => ['INF-301', 'INF-304', 'INF-303'],
    ];

    /** Estudiante con la solicitud todavía en borrador. */
    private const BORRADOR = ['2026010012' => ['INF-303', 'ING-301']];

    private const TURNOS = ['MANANA', 'TARDE', 'SIN_PREFERENCIA'];

    public function run(): void
    {
        $periodo = DB::table('core.periodo_academico')->where('codigo', '2027-I')->first();
        $plan = DB::table('core.plan_estudios')->where('codigo', 'PLAN-INF-2020')->value('id_plan');
        if ($periodo === null || $plan === null || ! DB::table('core.estudiante')->where('codigo_universitario', '2026010001')->exists()) {
            throw new RuntimeException('Falta la base académica. Ejecuta antes PortalBaseSeeder (o PortalSeeder).');
        }

        $this->permisos();
        $director = (int) DB::table('seguridad.usuario')->where('correo_institucional', 'director@portal.local')->value('id_usuario');
        $ventana = $this->ventana((int) $periodo->id_periodo, $director);
        $this->historial((int) $plan, $director);
        $this->limites();

        foreach (self::REGISTRADAS as $codigo => $cursos) {
            $this->solicitud($codigo, $cursos, (int) $periodo->id_periodo, (int) $plan, $ventana, true);
        }
        foreach (self::BORRADOR as $codigo => $cursos) {
            $this->solicitud($codigo, $cursos, (int) $periodo->id_periodo, (int) $plan, $ventana, false);
        }

        $this->command?->info('Pre Matrícula: permisos, ventana ordinaria 2027-I abierta, historial académico de 12 estudiantes, 5 solicitudes registradas y 1 borrador.');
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

    private function ventana(int $periodo, int $director): CronogramaPrematricula
    {
        return CronogramaPrematricula::query()->updateOrCreate(
            ['id_periodo' => $periodo, 'tipo' => CronogramaPrematricula::TIPO_ORDINARIA],
            [
                'fecha_inicio' => now()->subDays(3)->startOfDay(),
                'fecha_fin' => now()->addDays(25)->endOfDay(),
                'estado' => 'PROGRAMADA',
                'motivo' => 'Ventana ordinaria de prematrícula 2027-I',
                'zona_horaria' => 'America/Lima',
                'creado_por' => $director,
            ],
        );
    }

    /** Resultados oficiales: 2026-I cerrado y 2026-II en curso, derivados de TrayectoriaDemo. */
    private function historial(int $plan, int $director): void
    {
        $cerrado = (int) DB::table('core.periodo_academico')->where('codigo', '2026-I')->value('id_periodo');
        $activo = (int) DB::table('core.periodo_academico')->where('codigo', '2026-II')->value('id_periodo');
        $filas = 0;

        foreach (TrayectoriaDemo::estudiantes() as $codigo) {
            $estudiante = (int) DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_estudiante');
            foreach (TrayectoriaDemo::notas($codigo) as $curso => $nota) {
                $this->resultado($estudiante, $this->cursoPlan($plan, $curso), $cerrado, $nota, $nota >= TrayectoriaDemo::NOTA_MINIMA ? 'APROBADO' : 'DESAPROBADO');
                $filas++;
            }
            foreach (TrayectoriaDemo::cursosEnCurso($codigo) as $curso) {
                $this->resultado($estudiante, $this->cursoPlan($plan, $curso), $activo, null, 'EN_CURSO');
                $filas++;
            }
        }

        DB::table('prematricula.importacion_historial')->updateOrInsert(['sha256' => hash('sha256', 'portal-demo-historial-2026')], [
            'creado_por' => $director,
            'motivo' => 'Carga inicial de resultados oficiales de demostración',
            'resumen' => json_encode(['filas' => $filas, 'estudiantes' => 12, 'periodos' => ['2026-I', '2026-II']], JSON_THROW_ON_ERROR),
        ]);
    }

    private function resultado(int $estudiante, int $cursoPlan, int $periodo, ?int $nota, string $estado): void
    {
        DB::table('prematricula.historial_academico')->updateOrInsert(
            ['id_estudiante' => $estudiante, 'id_curso_plan' => $cursoPlan, 'id_periodo' => $periodo],
            ['nota_final' => $nota, 'estado' => $estado, 'actualizado_en' => now()],
        );
    }

    /** Un estudiante con carga ampliada y otro con carga reducida, para probar el límite de créditos. */
    private function limites(): void
    {
        foreach (['2026010006' => 24, '2026010003' => 16] as $codigo => $maximo) {
            DB::table('prematricula.limite_creditos_estudiante')->updateOrInsert(
                ['id_estudiante' => DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_estudiante')],
                ['creditos_maximos' => $maximo, 'actualizado_en' => now()],
            );
        }
    }

    /** @param list<string> $cursos */
    private function solicitud(string $codigo, array $cursos, int $periodo, int $plan, CronogramaPrematricula $ventana, bool $registrada): void
    {
        $estudiante = (int) DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_estudiante');
        if (SolicitudPrematricula::query()->where('id_estudiante', $estudiante)->where('id_periodo', $periodo)->exists()) {
            return;
        }

        DB::transaction(function () use ($estudiante, $cursos, $periodo, $plan, $ventana, $registrada): void {
            $solicitud = SolicitudPrematricula::query()->create([
                'id_estudiante' => $estudiante, 'id_periodo' => $periodo, 'estado' => SolicitudPrematricula::ESTADO_BORRADOR,
                'creado_en' => now(), 'actualizado_en' => now(),
            ]);
            foreach ($cursos as $posicion => $curso) {
                DetalleSolicitud::query()->create([
                    'id_solicitud' => $solicitud->id_solicitud,
                    'id_curso_plan' => $this->cursoPlan($plan, $curso),
                    'estado' => 'SELECCIONADO',
                    'preferencia_turno' => self::TURNOS[$posicion % 3],
                ]);
            }

            if ($registrada) {
                $revision = app(RegistroRevision::class)->registrar($solicitud, $ventana);
                $solicitud->update([
                    'estado' => SolicitudPrematricula::ESTADO_ENVIADA,
                    'enviada_en' => $revision->enviada_en,
                    'id_revision_vigente' => $revision->id_revision,
                    'actualizado_en' => now(),
                ]);
            }
            app(RevalidacionPrematricula::class)->evaluar($solicitud->refresh());
        });
    }

    private function cursoPlan(int $plan, string $codigo): int
    {
        $id = DB::table('core.curso_plan as cp')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('cp.id_plan', $plan)->where('c.codigo', $codigo)->value('cp.id_curso_plan');

        return (int) ($id ?? throw new RuntimeException("El curso {$codigo} no está en el plan."));
    }
}
