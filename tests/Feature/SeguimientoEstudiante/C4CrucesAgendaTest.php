<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Consejeria\AgendaConsejeriaService;
use App\Modules\SeguimientoEstudiante\Services\Consejeria\ConsejeriaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class C4CrucesAgendaTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $docenteDual;

    private User $docenteDos;

    private User $alumnoUno;

    private User $alumnoDos;

    private int $solicitudTutoriaUno;

    private int $solicitudTutoriaDos;

    private int $solicitudConsejeriaUno;

    private int $solicitudConsejeriaDos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Lunes 2026-11-16 07:00 Lima (semana activa dentro de 2026-II: 2026-08-01..2026-12-20)
        $this->travelTo(Carbon::parse('2026-11-16 07:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Docente Dos']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Alumno Dos']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'docente2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'alumno2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);
        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert([
            array_replace($estBase, ['id_estudiante' => 1005, 'id_persona' => 1005, 'codigo_universitario' => 'E2026005']),
        ]);

        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1004, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);

        $this->docenteDual = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->docenteDual->assignRole('profesor');
        $this->docenteDual->givePermissionTo([
            'seguimiento-estudiante.tutoria.view',
            'seguimiento-estudiante.tutoria.programar',
            'seguimiento-estudiante.consejeria.view',
        ]);

        $this->docenteDos = User::factory()->create(['email' => 'docente2@example.test']);
        $this->docenteDos->assignRole('profesor');
        $this->docenteDos->givePermissionTo(['seguimiento-estudiante.consejeria.view']);

        $this->alumnoUno = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumnoUno->assignRole('alumno');
        $this->alumnoDos = User::factory()->create(['email' => 'alumno2@example.test']);
        $this->alumnoDos->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumnoUno->id, 'id_persona' => 1001],
            ['id_usuario' => $this->docenteDual->id, 'id_persona' => 1002],
            ['id_usuario' => $this->docenteDos->id, 'id_persona' => 1004],
            ['id_usuario' => $this->alumnoDos->id, 'id_persona' => 1005],
        ]);

        DB::table('seguimiento_estudiante.tipo_atencion')->insert([
            ['nombre' => 'Tutoría'],
            ['nombre' => 'Consejería académica'],
        ]);

        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            'id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 10,
        ]);

        DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
            [
                'id_estudiante' => 1001, 'id_docente' => 101, 'id_periodo' => 202602,
                'fecha_asignacion' => '2026-11-01', 'fecha_inicio' => '2026-08-01',
                'motivo' => 'Asignación regular', 'id_usuario_asignador' => $this->docenteDual->id,
            ],
            [
                'id_estudiante' => 1005, 'id_docente' => 101, 'id_periodo' => 202602,
                'fecha_asignacion' => '2026-11-01', 'fecha_inicio' => '2026-08-01',
                'motivo' => 'Asignación regular', 'id_usuario_asignador' => $this->docenteDual->id,
            ],
        ]);

        // Matrícula activa para sección 901 en 2026-II
        $cronoId = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular',
            'fecha_inicio' => '2026-08-01 00:00:00-05:00', 'fecha_fin' => '2026-08-15 23:59:59-05:00',
        ], 'id_cronograma');
        $mat1 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronoId,
            'estado' => 'Confirmada', 'registrado_por' => 801,
        ], 'id_matricula');
        $mat2 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1005, 'id_periodo' => 202602, 'id_cronograma' => $cronoId,
            'estado' => 'Confirmada', 'registrado_por' => 801,
        ], 'id_matricula');
        DB::table('gestion_matriculas.matricula_detalle')->insert([
            ['id_matricula' => $mat1, 'id_seccion' => 901, 'estado' => 'Matriculado'],
            ['id_matricula' => $mat2, 'id_seccion' => 901, 'estado' => 'Matriculado'],
        ]);

        // Carga horaria: docenteDual dicta TEORIA en 901 (LUNES 10:00-12:00); docenteDos dicta TEORIA en 902
        $actTeoriaId = DB::table('gestion_horarios.actividad_academica')->insertGetId([
            'id_seccion' => 901, 'tipo_actividad' => 'TEORIA', 'dia_semana' => 'LUNES', 'hora_inicio' => '10:00:00', 'hora_fin' => '12:00:00',
        ], 'id_actividad');
        $actPracticaId = DB::table('gestion_horarios.actividad_academica')->insertGetId([
            'id_seccion' => 901, 'tipo_actividad' => 'PRACTICA', 'dia_semana' => 'LUNES', 'hora_inicio' => '14:00:00', 'hora_fin' => '16:00:00',
        ], 'id_actividad');
        DB::table('gestion_horarios.asignacion_docente')->insert([
            ['id_actividad' => $actTeoriaId, 'id_docente' => 101, 'estado' => 'CONFIRMADA'],
            ['id_actividad' => $actPracticaId, 'id_docente' => 101, 'estado' => 'CONFIRMADA'],
        ]);

        // Franja de consejería del docenteDual: LUNES 08:00-10:00 (turnos de 30 min)
        app(AgendaConsejeriaService::class)->registrarBloque(1002, 101, 202602, [
            'dia_semana' => 'LUNES', 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'duracion_minutos' => 30,
        ]);

        $this->solicitudTutoriaUno = (int) DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'tipo' => 'Tutoria',
            'clave_envio' => (string) Str::uuid(), 'asunto' => 'Tutoría 1', 'descripcion' => 'Apoyo general', 'estado' => 'Pendiente',
        ], 'id_solicitud');
        $this->solicitudTutoriaDos = (int) DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1005, 'id_periodo' => 202602, 'tipo' => 'Tutoria',
            'clave_envio' => (string) Str::uuid(), 'asunto' => 'Tutoría 2', 'descripcion' => 'Apoyo general', 'estado' => 'Pendiente',
        ], 'id_solicitud');

        $consejeria = app(ConsejeriaService::class);
        $this->solicitudConsejeriaUno = $consejeria->solicitar(1001, 20, 202602, 901, 'Dudas de punteros');
        $this->solicitudConsejeriaDos = $consejeria->solicitar(1005, 20, 202602, 901, 'Dudas de recursividad');
    }

    public function test_docente_dual_evita_cruces_bidireccionales_y_liberacion_al_cancelar(): void
    {
        $consejeria = app(ConsejeriaService::class);

        // 1. Consejería individual a las 08:00 bloquea Tutoría en el mismo horario o solapado (08:15)
        $consejeria->reservarTurno(1002, $this->docenteDual->id, $this->solicitudConsejeriaUno, '2026-11-16T08:00');
        $this->actingAs($this->docenteDual)->postJson(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1005, $this->solicitudTutoriaDos]),
            [
                'fecha_hora' => '2026-11-16T08:15', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Intento de cruce con consejería',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors('fecha_hora');

        // previsualizarLote evita el turno ocupado (08:00) y propone el siguiente turno libre (08:30)
        $lote = $consejeria->previsualizarLote(1002, 202602, [$this->solicitudConsejeriaDos], '2026-11-16');
        $this->assertCount(1, $lote['propuestas']);
        $this->assertSame('2026-11-16T08:30', $lote['propuestas'][0]['fecha_hora']);

        // 2. Consejería grupal a las 09:00 bloquea Tutoría de otro alumno a las 09:00
        $grupalId = $consejeria->programarGrupal(1002, 20, 202602, 901, [1005], [
            'tema' => 'Repaso de árbol binario', 'fecha_hora' => '2026-11-16T09:00', 'duracion_minutos' => 30,
        ]);
        $this->postJson(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1001, $this->solicitudTutoriaUno]),
            [
                'fecha_hora' => '2026-11-16T09:00', 'duracion_minutos' => 30,
                'modalidad' => 'VIRTUAL', 'lugar' => 'https://example.test/sala', 'nota' => 'Intento de cruce con grupal',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors('fecha_hora');

        // 3. Cancelación de consejería individual libera el turno para Tutoría o nueva Consejería
        $this->post(route('seguimiento-estudiante.consejeria.cancelar', $this->solicitudConsejeriaUno), [
            'motivo' => 'Reorganización de horario académico',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $turnosTrasCancelar = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1);
        $this->assertContains('2026-11-16T08:00', array_column($turnosTrasCancelar['turnos'], 'fecha_hora'));

        // Tutoría ocupa las 08:00 y bloquea Consejería a las 08:00; luego cancelar Tutoría lo libera de nuevo
        $this->post(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1001, $this->solicitudTutoriaUno]),
            [
                'fecha_hora' => '2026-11-16T08:00', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Cita de tutoría en turno libre',
            ]
        )->assertRedirect()->assertSessionHasNoErrors();

        $turnosConTutoria = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1);
        $this->assertNotContains('2026-11-16T08:00', array_column($turnosConTutoria['turnos'], 'fecha_hora'));

        $versionTut1 = (int) DB::table('seguimiento_estudiante.solicitud_estudiante')->where('id_solicitud', $this->solicitudTutoriaUno)->value('version');
        $this->post(
            route('seguimiento-estudiante.solicitudes.tutoria.resolver', [1001, $this->solicitudTutoriaUno, 'cancelar']),
            ['nota' => 'Cancelada por tutor para liberar espacio', 'version' => $versionTut1]
        )->assertRedirect()->assertSessionHasNoErrors();

        $turnosLibresTrasTutoria = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1);
        $this->assertContains('2026-11-16T08:00', array_column($turnosLibresTrasTutoria['turnos'], 'fecha_hora'));

        // Y cancelar grupal libera las 09:00 para tutoría o nueva consejería
        $this->post(route('seguimiento-estudiante.consejeria.grupal.cancelar', $grupalId), [
            'motivo' => 'Sesión grupal suspendida',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $turnosLibresGrupal = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1);
        $this->assertContains('2026-11-16T09:00', array_column($turnosLibresGrupal['turnos'], 'fecha_hora'));
    }

    public function test_duracion_real_grupal_cruce_de_estudiante_y_bloqueo_de_clases(): void
    {
        $consejeria = app(ConsejeriaService::class);

        // Tutoría de 1001 a las 08:30..09:00 con docenteDual
        $this->actingAs($this->docenteDual)->post(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1001, $this->solicitudTutoriaUno]),
            [
                'fecha_hora' => '2026-11-16T08:30', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Tutoría a las 08:30',
            ]
        )->assertRedirect()->assertSessionHasNoErrors();

        // Consejería grupal de 60 minutos iniciando a las 08:00 debe ser rechazada por invadir las 08:30
        $this->postJson(route('seguimiento-estudiante.consejeria.grupal.programar'), [
            'id_escuela' => 20, 'id_periodo' => 202602, 'id_seccion' => 901,
            'tema' => 'Taller extendido', 'fecha_hora' => '2026-11-16T08:00',
            'duracion_minutos' => 60, 'participantes' => [1005],
        ])->assertUnprocessable()->assertJsonValidationErrors('fecha_hora');

        // Cruce de estudiante entre distintos docentes:
        // docenteDos (102) tiene teoría en 901 y turno libre a las 08:30, pero 1001 ya está en Tutoría a las 08:30
        $actDos = DB::table('gestion_horarios.actividad_academica')->insertGetId([
            'id_seccion' => 901, 'tipo_actividad' => 'TEORIA', 'dia_semana' => 'LUNES', 'hora_inicio' => '16:00:00', 'hora_fin' => '18:00:00',
        ], 'id_actividad');
        DB::table('gestion_horarios.asignacion_docente')->insert([
            'id_actividad' => $actDos, 'id_docente' => 102, 'estado' => 'CONFIRMADA',
        ]);
        app(AgendaConsejeriaService::class)->registrarBloque(1004, 102, 202602, [
            'dia_semana' => 'LUNES', 'hora_inicio' => '08:00', 'hora_fin' => '09:30', 'duracion_minutos' => 30,
        ]);

        try {
            $consejeria->reservarTurno(1004, $this->docenteDos->id, $this->solicitudConsejeriaUno, '2026-11-16T08:30');
            $this->fail('Debió rechazar el cruce en la agenda del estudiante.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('fecha_hora', $e->errors());
        }

        // Tutoría tampoco puede programarse durante clase práctica del docente (LUNES 14:00-16:00)
        $this->postJson(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1005, $this->solicitudTutoriaDos]),
            [
                'fecha_hora' => '2026-11-16T14:30', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Intento durante clase práctica',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors('fecha_hora');
    }

    public function test_cambio_de_teoria_a_practica_vencimiento_de_periodo_y_fallo_de_horarios(): void
    {
        // 1. Cambiar carga de docenteDual de TEORIA a PRACTICA revoca consejería pero conserva tutoría
        DB::table('gestion_horarios.actividad_academica')
            ->where('id_seccion', 901)->where('tipo_actividad', 'TEORIA')
            ->update(['tipo_actividad' => 'PRACTICA']);

        $turnosSinTeoria = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1);
        $this->assertFalse($turnosSinTeoria['disponible']);
        $this->assertSame([], $turnosSinTeoria['turnos']);

        // Tutoría sigue permitida en horario libre (12:30)
        $this->actingAs($this->docenteDual)->post(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1001, $this->solicitudTutoriaUno]),
            [
                'fecha_hora' => '2026-11-16T12:30', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Tutoría vigente pese a cambio de carga',
            ]
        )->assertRedirect()->assertSessionHasNoErrors();

        // 2. Vencimiento o desborde del fin del período bloquea turnos y citas posteriores al cierre
        DB::table('core.periodo_academico')->where('id_periodo', 202602)->update(['fecha_fin' => '2026-11-20']);
        $turnosAntesDelFin = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 10);
        $this->assertEmpty(array_filter(
            $turnosAntesDelFin['turnos'],
            fn (array $t): bool => substr($t['fecha_hora'], 0, 10) > '2026-11-20',
        ));
        $this->postJson(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1005, $this->solicitudTutoriaDos]),
            [
                'fecha_hora' => '2026-11-23T13:00', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Fecha posterior al fin del período',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors('fecha_hora');

        DB::table('core.periodo_academico')->where('id_periodo', 202602)->update(['fecha_fin' => '2026-11-15']);
        $this->assertFalse(app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1)['disponible']);
        $this->postJson(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1005, $this->solicitudTutoriaDos]),
            [
                'fecha_hora' => '2026-11-16T13:00', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Período ya vencido',
            ]
        )->assertNotFound();

        // Restaurar período y teoría para probar indisponibilidad real de Horarios (SQLSTATE 42P01 reversible en transacción)
        DB::table('core.periodo_academico')->where('id_periodo', 202602)->update(['fecha_fin' => '2026-12-20']);
        DB::table('gestion_horarios.actividad_academica')->where('hora_inicio', '10:00:00')->update(['tipo_actividad' => 'TEORIA']);

        DB::statement('ALTER TABLE gestion_horarios.actividad_academica RENAME TO actividad_academica_caida');

        $this->actingAs($this->docenteDual)->get(route('seguimiento-estudiante.consejeria.index'))
            ->assertOk()
            ->assertSee('No es posible acreditar disponibilidad horaria porque Horarios no está disponible.');

        $this->postJson(
            route('seguimiento-estudiante.solicitudes.tutoria.programar', [1005, $this->solicitudTutoriaDos]),
            [
                'fecha_hora' => '2026-11-16T13:00', 'duracion_minutos' => 30,
                'modalidad' => 'PRESENCIAL', 'lugar' => 'Oficina 1', 'nota' => 'Horarios no disponible',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors('fecha_hora');

        DB::statement('ALTER TABLE gestion_horarios.actividad_academica_caida RENAME TO actividad_academica');
    }
}
