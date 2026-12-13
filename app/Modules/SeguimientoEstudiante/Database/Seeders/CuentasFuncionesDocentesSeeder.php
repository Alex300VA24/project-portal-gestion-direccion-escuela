<?php

namespace App\Modules\SeguimientoEstudiante\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Completa cuentas docentes de desarrollo/demo para cubrir todas las combinaciones
 * de funciones automáticas (Ambas, Solo Consejería, Solo Tutoría, Solo Docencia)
 * y candidato limpio a Coordinación de Tutoría. Contraseña común: Portal2026!
 *
 *   php artisan db:seed --class="App\Modules\SeguimientoEstudiante\Database\Seeders\CuentasFuncionesDocentesSeeder"
 */
final class CuentasFuncionesDocentesSeeder extends Seeder
{
    public const CLAVE = 'Portal2026!';

    public function run(): void
    {
        $escuela = (int) DB::table('core.escuela_profesional')->where('codigo', 'EP-INF')->value('id_escuela');
        $periodo = (int) DB::table('core.periodo_academico')->where('codigo', '2026-II')->value('id_periodo');
        $plan = (int) DB::table('core.plan_estudios')->where('codigo', 'PLAN-INF-2020')->value('id_plan');
        $departamento = (int) DB::table('core.departamento_academico')->where('codigo', 'DA-INF')->value('id_departamento');
        $seccionPractica = (int) DB::table('core.seccion')->where('id_periodo', $periodo)->orderBy('id_seccion')->value('id_seccion');

        if ($escuela === 0 || $periodo === 0 || $departamento === 0 || $seccionPractica === 0) {
            throw new RuntimeException('Falta ejecutar PortalSeeder / PortalBaseSeeder antes de CuentasFuncionesDocentesSeeder.');
        }

        $this->call(PermisosSeguimientoSeeder::class);

        // 1. Docente solo Tutor (carga PRACTICA sin TEORIA + tutor_habilitado + tutorado activo)
        $docTutor = $this->asegurarDocenteCuenta(
            email: 'tutor@portal.local',
            documento: '70000021',
            nombres: 'Elena',
            paterno: 'Salazar',
            materno: 'Quispe',
            codigoDocente: 'DOC-TUTOR',
            departamento: $departamento,
        );
        $this->asegurarActividadPractica($seccionPractica, $docTutor['id_docente'], 'SABADO', '08:00:00', '09:40:00');
        DB::table('seguimiento_estudiante.tutor_habilitado')->insertOrIgnore([
            'id_docente' => $docTutor['id_docente'],
            'id_escuela' => $escuela,
            'id_periodo' => $periodo,
            'capacidad' => 20,
        ]);
        $this->asegurarTutoradoPara($docTutor['id_docente'], $escuela, $plan, $periodo);

        // 2. Docente solo Docencia/Práctica (carga PRACTICA sin TEORIA, sin tutor_habilitado)
        $docPrac = $this->asegurarDocenteCuenta(
            email: 'docente.practica@portal.local',
            documento: '70000022',
            nombres: 'Marco',
            paterno: 'Gutiérrez',
            materno: 'Vera',
            codigoDocente: 'DOC-PRAC',
            departamento: $departamento,
        );
        $this->asegurarActividadPractica($seccionPractica, $docPrac['id_docente'], 'SABADO', '10:00:00', '11:40:00');

        // 3. Docente candidato limpio para probar relevo a Coordinación en /seguimiento-estudiante/accesos
        $this->asegurarDocenteCuenta(
            email: 'coordinador@portal.local',
            documento: '70000023',
            nombres: 'Lucía',
            paterno: 'Campos',
            materno: 'Torres',
            codigoDocente: 'DOC-COORD',
            departamento: $departamento,
        );

        $this->command?->info('Cuentas docentes demo listas (Portal2026!): profesor@portal.local [Ambas], docente-ajeno@portal.local [Solo Consejería], tutor@portal.local [Solo Tutoría], docente.practica@portal.local [Solo Docencia], coordinador@portal.local [Candidato Coordinación].');
    }

    /** @return array{id_persona:int,id_docente:int,id_usuario:int} */
    private function asegurarDocenteCuenta(
        string $email,
        string $documento,
        string $nombres,
        string $paterno,
        string $materno,
        string $codigoDocente,
        int $departamento,
    ): array {
        DB::table('core.persona')->updateOrInsert(
            ['tipo_documento' => 'DNI', 'numero_documento' => $documento],
            ['nombres' => $nombres, 'apellido_paterno' => $paterno, 'apellido_materno' => $materno, 'sexo' => 'M'],
        );
        $persona = (int) DB::table('core.persona')->where(['tipo_documento' => 'DNI', 'numero_documento' => $documento])->value('id_persona');

        DB::table('core.docente')->updateOrInsert(
            ['codigo_docente' => $codigoDocente],
            [
                'id_persona' => $persona,
                'id_departamento' => $departamento,
                'categoria' => 'Asociado',
                'condicion' => 'Ordinario',
                'dedicacion' => 'Tiempo completo',
                'grado_academico' => 'Magíster',
                'horas_maximas' => 20,
                'estado' => 'Activo',
            ],
        );
        $docente = (int) DB::table('core.docente')->where('codigo_docente', $codigoDocente)->value('id_docente');

        $usuario = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => "{$nombres} {$paterno}",
                'email_verified_at' => now(),
                'password' => Hash::make(self::CLAVE),
            ],
        );
        $usuario->syncRoles(['profesor']);

        DB::table('seguridad.usuario')->updateOrInsert(
            ['correo_institucional' => $email],
            [
                'id_persona' => $persona,
                'contrasena_hash' => $usuario->password,
                'estado' => 'Activo',
                'debe_cambiar_contrasena' => false,
            ],
        );

        DB::table('seguimiento_estudiante.identidad_cuenta')->insertOrIgnore([
            'id_usuario' => $usuario->getKey(),
            'id_persona' => $persona,
        ]);

        return ['id_persona' => $persona, 'id_docente' => $docente, 'id_usuario' => (int) $usuario->getKey()];
    }

    private function asegurarActividadPractica(int $seccion, int $docente, string $dia, string $inicio, string $fin): void
    {
        $existe = DB::table('gestion_horarios.asignacion_docente as ad')
            ->join('gestion_horarios.actividad_academica as aa', 'aa.id_actividad', '=', 'ad.id_actividad')
            ->where(['ad.id_docente' => $docente, 'aa.id_seccion' => $seccion, 'aa.tipo_actividad' => 'PRACTICA'])
            ->exists();

        if ($existe) {
            return;
        }

        $actId = (int) DB::table('gestion_horarios.actividad_academica')->insertGetId([
            'id_seccion' => $seccion,
            'tipo_actividad' => 'PRACTICA',
            'dia_semana' => $dia,
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
        ], 'id_actividad');

        DB::table('gestion_horarios.asignacion_docente')->insert([
            'id_actividad' => $actId,
            'id_docente' => $docente,
            'estado' => 'CONFIRMADA',
        ]);
    }

    private function asegurarTutoradoPara(int $docente, int $escuela, int $plan, int $periodo): void
    {
        $ingreso = (int) DB::table('core.periodo_academico')->where('codigo', '2026-I')->value('id_periodo');
        $modalidad = (int) DB::table('core.modalidad_ingreso')->where('codigo', 'ORD')->value('id_modalidad');

        DB::table('core.persona')->updateOrInsert(
            ['tipo_documento' => 'DNI', 'numero_documento' => '70000024'],
            ['nombres' => 'Diego', 'apellido_paterno' => 'Navarro', 'apellido_materno' => 'Cruz', 'sexo' => 'M'],
        );
        $personaEst = (int) DB::table('core.persona')->where(['tipo_documento' => 'DNI', 'numero_documento' => '70000024'])->value('id_persona');

        DB::table('core.estudiante')->updateOrInsert(
            ['codigo_universitario' => '2026010013'],
            [
                'id_persona' => $personaEst,
                'id_escuela' => $escuela,
                'id_plan' => $plan,
                'id_periodo_ingreso' => $ingreso ?: $periodo,
                'id_modalidad_ingreso' => $modalidad,
                'estado' => 'Activo',
            ],
        );
        $estId = (int) DB::table('core.estudiante')->where('codigo_universitario', '2026010013')->value('id_estudiante');

        $yaActiva = DB::table('seguimiento_estudiante.tutor_asignacion')
            ->where(['id_estudiante' => $estId, 'id_periodo' => $periodo, 'estado' => 'Activa'])
            ->exists();

        if (! $yaActiva) {
            DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
                'id_docente' => $docente,
                'id_estudiante' => $estId,
                'id_periodo' => $periodo,
                'fecha_asignacion' => '2026-09-01',
                'estado' => 'Activa',
                'tipo' => 'Tutoria',
            ]);
        }
    }
}
