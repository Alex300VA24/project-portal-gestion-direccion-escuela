<?php

namespace App\Modules\GestionMatriculas\Database\Seeders;

use App\Shared\Database\Seeders\TrayectoriaDemo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos y datos de demostración de Matricular no Regular. Idempotente.
 *
 *   php artisan db:seed --class="App\Modules\GestionMatriculas\Database\Seeders\GestionMatriculasSeeder"
 *
 * Requiere la base académica (PortalBaseSeeder). Carga los cronogramas de matrícula de 2026-I y
 * 2026-II, la matrícula de los 12 estudiantes en ambos períodos, los componentes de evaluación de
 * cada sección con las notas de 2026-I, las actas (cerradas en 2026-I, abiertas en 2026-II), algo de
 * asistencia y una reserva de matrícula. Las cifras salen de TrayectoriaDemo, la misma fuente que
 * usa Pre Matrícula, así que el historial coincide entre módulos.
 */
final class GestionMatriculasSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const PERMISOS = [
        'director_escuela' => ['gestion-matriculas.view'],
        'secretaria' => ['gestion-matriculas.view'],
        'alumno' => ['gestion-matriculas.view'],
    ];

    /** Componentes de evaluación de cada sección: [nombre, peso]. Suman 100. */
    private const COMPONENTES = [['Práctica calificada', 30], ['Examen parcial', 30], ['Examen final', 40]];

    public function run(): void
    {
        $cerrado = (int) DB::table('core.periodo_academico')->where('codigo', '2026-I')->value('id_periodo');
        $activo = (int) DB::table('core.periodo_academico')->where('codigo', '2026-II')->value('id_periodo');
        $registrador = (int) DB::table('seguridad.usuario')->where('correo_institucional', 'secretaria@portal.local')->value('id_usuario');
        if ($cerrado === 0 || $activo === 0 || $registrador === 0 || ! DB::table('core.estudiante')->where('codigo_universitario', '2026010001')->exists()) {
            throw new RuntimeException('Falta la base académica. Ejecuta antes PortalBaseSeeder (o PortalSeeder).');
        }

        $this->permisos();
        $cronogramas = [
            $cerrado => $this->cronograma($cerrado, '2026-03-30 08:00:00-05', '2026-04-10 23:59:00-05'),
            $activo => $this->cronograma($activo, '2026-08-10 08:00:00-05', '2026-08-21 23:59:00-05'),
        ];

        foreach (TrayectoriaDemo::estudiantes() as $codigo) {
            $estudiante = (int) DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_estudiante');
            $notas = TrayectoriaDemo::notas($codigo);

            $this->matricular($estudiante, $cerrado, $cronogramas[$cerrado], $registrador, array_keys($notas), $notas);
            $this->matricular($estudiante, $activo, $cronogramas[$activo], $registrador, TrayectoriaDemo::cursosEnCurso($codigo), []);
        }

        $this->componentesYActas($cerrado, $activo, $registrador);
        $this->asistencia($activo);

        DB::table('gestion_matriculas.limite_creditos')->updateOrInsert(
            ['id_estudiante' => DB::table('core.estudiante')->where('codigo_universitario', '2026010003')->value('id_estudiante'), 'id_periodo' => $activo],
            ['creditos_maximos' => 16, 'motivo' => 'Carga reducida por rendimiento académico del período anterior.'],
        );
        DB::table('gestion_matriculas.reserva_matricula')->updateOrInsert(
            ['id_estudiante' => DB::table('core.estudiante')->where('codigo_universitario', '2026010005')->value('id_estudiante'),
                'id_periodo' => DB::table('core.periodo_academico')->where('codigo', '2027-I')->value('id_periodo')],
            ['motivo' => 'Motivos de salud acreditados con certificado médico.', 'resolucion' => 'Pendiente'],
        );

        $this->command?->info('Matricular no Regular: permisos, 2 cronogramas, 24 matrículas con su detalle, componentes, notas de 2026-I, actas, asistencia, un límite de créditos y una reserva.');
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

    private function cronograma(int $periodo, string $inicio, string $fin): int
    {
        DB::table('gestion_matriculas.cronograma_matricula')->updateOrInsert(
            ['id_periodo' => $periodo, 'tipo' => 'Ordinaria'], ['fecha_inicio' => $inicio, 'fecha_fin' => $fin],
        );

        return (int) DB::table('gestion_matriculas.cronograma_matricula')->where('id_periodo', $periodo)->where('tipo', 'Ordinaria')->value('id_cronograma');
    }

    /**
     * @param  list<string>  $cursos
     * @param  array<string, int>  $notas  nota final por curso; vacío si el período sigue en curso
     */
    private function matricular(int $estudiante, int $periodo, int $cronograma, int $registrador, array $cursos, array $notas): void
    {
        DB::table('gestion_matriculas.matricula')->updateOrInsert(
            ['id_estudiante' => $estudiante, 'id_periodo' => $periodo],
            ['id_cronograma' => $cronograma, 'estado' => 'Matriculada', 'registrado_por' => $registrador],
        );
        $matricula = (int) DB::table('gestion_matriculas.matricula')->where('id_estudiante', $estudiante)->where('id_periodo', $periodo)->value('id_matricula');

        foreach ($cursos as $curso) {
            $seccion = $this->seccion($periodo, $curso);
            DB::table('gestion_matriculas.matricula_detalle')->updateOrInsert(
                ['id_matricula' => $matricula, 'id_seccion' => $seccion],
                ['estado' => 'Matriculado', 'nota_final' => $notas[$curso] ?? null],
            );
        }
    }

    /** Componentes de evaluación en todas las secciones con matrícula, notas de 2026-I y actas. */
    private function componentesYActas(int $cerrado, int $activo, int $registrador): void
    {
        $secciones = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->distinct()->get(['s.id_seccion', 's.id_periodo']);

        foreach ($secciones as $seccion) {
            foreach (self::COMPONENTES as $orden => [$nombre, $peso]) {
                DB::table('gestion_matriculas.componente_evaluacion')->updateOrInsert(
                    ['id_seccion' => $seccion->id_seccion, 'nombre' => $nombre], ['peso' => $peso, 'orden' => $orden + 1],
                );
            }

            $cierre = (int) $seccion->id_periodo === $cerrado;
            DB::table('gestion_matriculas.acta_notas')->updateOrInsert(
                ['id_seccion' => $seccion->id_seccion],
                $cierre
                    ? ['estado' => 'Cerrada', 'cerrada_por' => $registrador, 'cerrada_en' => '2026-08-05 17:00:00-05']
                    : ['estado' => 'Abierta', 'cerrada_por' => null, 'cerrada_en' => null],
            );
        }

        // Notas de 2026-I: cada componente replica la nota final del estudiante.
        $detalles = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->where('s.id_periodo', $cerrado)->whereNotNull('d.nota_final')
            ->get(['d.id_detalle', 'd.id_seccion', 'd.nota_final']);
        $componentes = DB::table('gestion_matriculas.componente_evaluacion')->get(['id_componente', 'id_seccion'])->groupBy('id_seccion');

        foreach ($detalles as $detalle) {
            foreach ($componentes[$detalle->id_seccion] ?? [] as $componente) {
                DB::table('gestion_matriculas.nota')->updateOrInsert(
                    ['id_detalle' => $detalle->id_detalle, 'id_componente' => $componente->id_componente],
                    ['valor' => $detalle->nota_final, 'registrado_por' => $registrador],
                );
            }
        }
    }

    /** Tres clases registradas de 2026-II por cada matrícula en curso. */
    private function asistencia(int $activo): void
    {
        $detalles = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->where('s.id_periodo', $activo)->get(['d.id_detalle']);

        foreach ($detalles as $posicion => $detalle) {
            foreach (['2026-09-01', '2026-09-08', '2026-09-15'] as $indice => $fecha) {
                DB::table('gestion_matriculas.asistencia')->updateOrInsert(
                    ['id_detalle' => $detalle->id_detalle, 'fecha' => $fecha],
                    ['estado' => ($posicion + $indice) % 7 === 0 ? 'Falta' : 'Presente'],
                );
            }
        }
    }

    private function seccion(int $periodo, string $curso): int
    {
        $id = DB::table('core.seccion as s')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('s.id_periodo', $periodo)->where('c.codigo', $curso)->where('s.codigo', 'A')->value('s.id_seccion');

        return (int) ($id ?? throw new RuntimeException("No hay sección A de {$curso} en el período {$periodo}."));
    }
}
