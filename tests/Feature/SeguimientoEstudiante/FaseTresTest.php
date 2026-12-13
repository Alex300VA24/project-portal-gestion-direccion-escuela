<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\Bienestar\Models\CasoBienestar;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Consejeria\AgendaConsejeriaService;
use App\Modules\SeguimientoEstudiante\Services\Consejeria\ConsejeriaService;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionAutomaticaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CambioTutorService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CanalizacionService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\DerivacionBienestarService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\SeguimientoIndividualService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class FaseTresTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director;

    private User $tutor1;

    private User $tutor2;

    private User $alumno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Lunes 2026-11-16 07:00 Lima
        $this->travelTo(Carbon::parse('2026-11-16 07:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Tutor Dos']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Alumno Dos']),
            array_replace($personaBase, ['id_persona' => 1006, 'numero_documento' => '70001006', 'nombres' => 'Alumno Tres']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'director@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'tutor2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'alumno2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 806, 'id_persona' => 1006, 'correo_institucional' => 'alumno3@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert([
            array_replace($estBase, ['id_estudiante' => 1005, 'id_persona' => 1005, 'codigo_universitario' => 'E2026005']),
            array_replace($estBase, ['id_estudiante' => 1006, 'id_persona' => 1006, 'codigo_universitario' => 'E2026006']),
        ]);

        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1004, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);

        $this->director = User::factory()->create(['email' => 'director@example.test']);
        $this->director->assignRole('director_escuela');
        $this->tutor1 = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->tutor1->assignRole('profesor');
        $this->tutor2 = User::factory()->create(['email' => 'tutor2@example.test']);
        $this->tutor2->assignRole('profesor');
        $this->alumno = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumno->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno->id, 'id_persona' => 1001],
            ['id_usuario' => $this->tutor1->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director->id, 'id_persona' => 1003],
            ['id_usuario' => $this->tutor2->id, 'id_persona' => 1004],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            'id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            ['id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 1],
            ['id_docente' => 102, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 2],
        ]);
    }

    public function test_pa3_1_asignacion_automatica_por_riesgo_cambio_de_tutor_y_canalizacion(): void
    {
        $criterioId = DB::table(CorteSat::CRITERIOS)->insertGetId([
            'id_escuela' => 20, 'id_periodo' => 202602, 'revision' => 1, 'corte' => '2026-11-15',
            'fuente' => 'RD-01', 'reglas' => '{}', 'aprobado_por' => $this->director->id,
        ]);
        DB::table(CorteSat::EVALUACIONES)->insert([
            ['id_criterio' => $criterioId, 'id_estudiante' => 1001, 'id_seccion' => 901, 'nivel' => 'NEGRA', 'evidencia' => '{}', 'huella' => str_repeat('a', 64)],
            ['id_criterio' => $criterioId, 'id_estudiante' => 1005, 'id_seccion' => 901, 'nivel' => 'ROJA', 'evidencia' => '{}', 'huella' => str_repeat('b', 64)],
            ['id_criterio' => $criterioId, 'id_estudiante' => 1006, 'id_seccion' => 901, 'nivel' => 'VERDE', 'evidencia' => '{}', 'huella' => str_repeat('c', 64)],
        ]);

        $auto = app(AsignacionAutomaticaService::class);
        $propuesta = $auto->propuesta(1003, 20, 202602);
        $this->assertCount(2, $propuesta['asignaciones']);
        $this->assertSame(1001, $propuesta['asignaciones'][0]['id_estudiante']);
        $this->assertSame(101, $propuesta['asignaciones'][0]['id_docente']);
        $this->assertSame(1005, $propuesta['asignaciones'][1]['id_estudiante']);
        $this->assertSame(102, $propuesta['asignaciones'][1]['id_docente']);

        // Confirmar automática y verificar que repetir con misma firma rechaza cambio y mantiene 1 tutoría por alumno
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.asignaciones.automatica.confirmar', [20, 202602]), [
            'firma' => $propuesta['firma'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('seguimiento-estudiante.asignaciones.automatica.confirmar', [20, 202602]), [
            'firma' => $propuesta['firma'],
        ])->assertSessionHasErrors('propuesta');
        $this->assertDatabaseHas('seguimiento_estudiante.tutor_asignacion', ['id_estudiante' => 1001, 'id_docente' => 101, 'estado' => 'Activa']);
        $this->assertDatabaseMissing('seguimiento_estudiante.tutor_asignacion', ['id_estudiante' => 1006, 'estado' => 'Activa']);

        // Alumno 1001 solicita cambio de tutor -> no altera la asignación hasta aprobación de Coordinación
        $this->actingAs($this->alumno)->post(route('seguimiento-estudiante.solicitudes.tutoria.cambio-tutor', 1001), [
            'id_periodo' => 202602, 'motivo' => 'Solicito cambio de tutor por incompatibilidad de horarios.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $cambioId = DB::table(CambioTutorService::TABLA)->where('id_estudiante', 1001)->value('id');
        $this->assertDatabaseHas('seguimiento_estudiante.tutor_asignacion', ['id_estudiante' => 1001, 'id_docente' => 101, 'estado' => 'Activa']);

        $this->actingAs($this->director)->post(route('seguimiento-estudiante.asignaciones.cambio-tutor.resolver', [20, 202602, $cambioId]), [
            'decision' => 'Aprobada', 'id_docente' => 102, 'motivo' => 'Cambio aprobado por Coordinación',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('seguimiento_estudiante.tutor_asignacion', ['id_estudiante' => 1001, 'id_docente' => 101, 'estado' => 'Finalizada']);
        $this->assertDatabaseHas('seguimiento_estudiante.tutor_asignacion', ['id_estudiante' => 1001, 'id_docente' => 102, 'estado' => 'Activa']);

        // Canalización de caso longitudinal hacia Tutoría -> atención -> F5 -> retorno a Monitoreado
        $casoId = DB::table(ExpedienteLongitudinalService::CASOS)->insertGetId([
            'clave' => 'CONT-202602', 'id_estudiante' => 1001, 'id_escuela' => 20, 'id_periodo' => 202602,
            'origen' => 'CONTINUIDAD', 'tipo' => 'Tutoria', 'estado' => 'Pendiente de canalización',
        ]);
        $solId = app(CanalizacionService::class)->canalizar(1003, 20, 202602, $casoId);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, ['id' => $casoId, 'estado' => 'Canalizado']);

        DB::table('seguimiento_estudiante.tipo_atencion')->insert(['nombre' => 'Tutoría']);
        $this->actingAs($this->tutor2)->post(route('seguimiento-estudiante.solicitudes.tutoria.programar', [1001, $solId]), [
            'fecha_hora' => '2026-11-17T10:00',
            'duracion_minutos' => 30,
            'modalidad' => 'PRESENCIAL',
            'lugar' => 'Oficina 2',
            'nota' => 'Cita inicial por canalización de seguimiento',
            'version' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2026-11-17 11:00', 'America/Lima'));
        $this->post(route('seguimiento-estudiante.solicitudes.tutoria.resolver', [1001, $solId, 'registrar']), [
            'asistencia' => 'ASISTIO',
            'actividad' => 'Revisión académica',
            'acuerdos' => 'Asistir a asesorías',
            'version' => 2,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('seguimiento_estudiante.ficha_f5', ['tipo' => 'Tutoria', 'resultado' => 'ATENDIDA']);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, ['id' => $casoId, 'estado' => 'Monitoreado']);
    }

    public function test_pa3_2_consejeria_sin_cruces_lotes_grupal_y_continuacion_f5(): void
    {
        $actId = DB::table('gestion_horarios.actividad_academica')->insertGetId([
            'id_seccion' => 901, 'tipo_actividad' => 'TEORIA', 'dia_semana' => 'LUNES', 'hora_inicio' => '10:00', 'hora_fin' => '12:00',
        ], 'id_actividad');
        DB::table('gestion_horarios.asignacion_docente')->insert([
            'id_actividad' => $actId, 'id_docente' => 101, 'estado' => 'CONFIRMADA',
        ]);

        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $mat1 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada', 'registrado_por' => 801,
        ], 'id_matricula');
        $mat2 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1005, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada', 'registrado_por' => 801,
        ], 'id_matricula');
        DB::table('gestion_matriculas.matricula_detalle')->insert([
            ['id_matricula' => $mat1, 'id_seccion' => 901, 'estado' => 'Matriculado'],
            ['id_matricula' => $mat2, 'id_seccion' => 901, 'estado' => 'Matriculado'],
        ]);

        // Bloque solapado con clase (10:00-12:00) se rechaza; bloque libre (08:00-10:00) se acepta
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.consejeria.disponibilidad.guardar'), [
            'id_periodo' => 202602, 'dia_semana' => 'LUNES', 'hora_inicio' => '09:30', 'hora_fin' => '11:30', 'duracion_minutos' => 30,
        ])->assertSessionHasErrors('hora_inicio');
        $this->post(route('seguimiento-estudiante.consejeria.disponibilidad.guardar'), [
            'id_periodo' => 202602, 'dia_semana' => 'LUNES', 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'duracion_minutos' => 30,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $agenda = app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1);
        $this->assertTrue($agenda['disponible']);
        $horas = array_column($agenda['turnos'], 'fecha_hora');
        $this->assertContains('2026-11-16T08:30', $horas);
        $this->assertNotContains('2026-11-16T10:00', $horas);

        $consejeria = app(ConsejeriaService::class);
        $sol1 = $consejeria->solicitar(1001, 20, 202602, 901, 'Dudas en arreglos');
        $sol2 = $consejeria->solicitar(1005, 20, 202602, 901, 'Dudas en recursividad');

        // Vista previa en lote no guarda reservas
        $preview = $consejeria->previsualizarLote(1002, 202602, [$sol1, $sol2], '2026-11-16');
        $this->assertCount(2, $preview['propuestas']);
        $this->assertDatabaseCount('seguimiento_estudiante.atencion', 0);

        // Reservar 08:00 en sol1 impide reservar el mismo turno en sol2
        $atencion1 = $consejeria->reservarTurno(1002, $this->tutor1->id, $sol1, '2026-11-16T08:00');
        try {
            $consejeria->reservarTurno(1002, $this->tutor1->id, $sol2, '2026-11-16T08:00');
            $this->fail('No debió permitir dos reservas sobre el mismo turno.');
        } catch (ValidationException) {
        }

        // Consejería grupal directa por el docente de sección: rechaza turno ocupado (08:00) y programa turno libre (09:00) sin pasar por Coordinación
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.consejeria.grupal.programar'), [
            'id_escuela' => 20, 'id_periodo' => 202602, 'id_seccion' => 901,
            'tema' => 'Repaso ocupado', 'fecha_hora' => '2026-11-16T08:00', 'duracion_minutos' => 30,
            'participantes' => [1001, 1005],
        ])->assertSessionHasErrors('fecha_hora');
        $this->post(route('seguimiento-estudiante.consejeria.grupal.programar'), [
            'id_escuela' => 20, 'id_periodo' => 202602, 'id_seccion' => 901,
            'tema' => 'Repaso grupal', 'fecha_hora' => '2026-11-16T09:00', 'duracion_minutos' => 30,
            'participantes' => [1001, 1005],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('seguimiento_estudiante.consejeria_grupal', [
            'id_seccion' => 901, 'tema' => 'Repaso grupal', 'estado' => 'Programada',
        ]);
        $horasLuego = array_column(app(AgendaConsejeriaService::class)->turnosDisponibles(101, 202602, '2026-11-16', 1)['turnos'], 'fecha_hora');
        $this->assertNotContains('2026-11-16T09:00', $horasLuego);

        // F5 NUEVA_CONSEJERIA deduplica continuación y REMITIR_TUTORIA crea solicitud de Tutoría
        $r1 = $consejeria->registrarResultado($this->tutor1, 1002, $atencion1, ['resultado' => 'NUEVA_CONSEJERIA', 'acuerdos' => 'Revisar guía 2']);
        $r2 = $consejeria->registrarResultado($this->tutor1, 1002, $atencion1, ['resultado' => 'NUEVA_CONSEJERIA', 'acuerdos' => 'Revisar guía 2']);
        $this->assertSame($r1['siguiente_solicitud'], $r2['siguiente_solicitud']);

        $atencion2 = $consejeria->reservarTurno(1002, $this->tutor1->id, $sol2, '2026-11-16T08:30');
        $rem = $consejeria->registrarResultado($this->tutor1, 1002, $atencion2, ['resultado' => 'REMITIR_TUTORIA', 'acuerdos' => 'Derivar a tutoría']);
        $this->assertDatabaseHas('seguimiento_estudiante.solicitud_estudiante', [
            'id_solicitud' => $rem['siguiente_solicitud'], 'tipo' => 'Tutoria', 'id_estudiante' => 1005,
        ]);
    }

    public function test_pa3_3_seguimiento_individual_y_derivacion_f6_con_bienestar(): void
    {
        DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
            'id_docente' => 101, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01',
        ]);
        $tipo = DB::table('seguimiento_estudiante.tipo_atencion')->insertGetId(['nombre' => 'Tutoría'], 'id_tipo_atencion');
        $sol = DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'tipo' => 'Tutoria', 'asunto' => 'Atención F5', 'estado' => 'Atendida',
        ], 'id_solicitud');
        $atencion = DB::table('seguimiento_estudiante.atencion')->insertGetId([
            'id_asignacion' => DB::table('seguimiento_estudiante.tutor_asignacion')->value('id_asignacion'),
            'id_tipo_atencion' => $tipo, 'id_solicitud' => $sol,
            'fecha_hora' => '2026-11-15T10:00:00-05:00', 'duracion_minutos' => 30,
            'observaciones' => 'Nota privada confidencial del tutor',
        ], 'id_atencion');

        // Seguimiento individual: apertura, 2 revisiones, notificación por vencimiento y cierre
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.seguimientos.abrir', 1001), [
            'id_periodo' => 202602, 'objetivo' => 'Mejorar asistencia semanal', 'proxima_revision' => '2026-11-16', 'id_atencion' => $atencion,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $segId = DB::table(SeguimientoIndividualService::TABLA)->where('id_estudiante', 1001)->value('id');

        $this->artisan('seguimiento-estudiante:vigilar-seguimientos')->assertExitCode(0);
        $this->assertDatabaseCount('seguimiento_estudiante.tutoria_aviso', 1);

        $this->post(route('seguimiento-estudiante.seguimientos.revision', [1001, $segId]), [
            'objetivo' => 'Mejorar asistencia semanal', 'observacion' => 'Primera revisión favorable', 'proxima_revision' => '2026-11-23',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('seguimiento-estudiante.seguimientos.revision', [1001, $segId]), [
            'objetivo' => 'Mantener asistencia al 90%', 'observacion' => 'Segunda revisión satisfactoria',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount(SeguimientoIndividualService::REVISIONES, 3);

        $this->post(route('seguimiento-estudiante.seguimientos.cerrar', [1001, $segId]), [
            'motivo' => 'Objetivo alcanzado satisfactoriamente',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas(SeguimientoIndividualService::TABLA, ['id' => $segId, 'estado' => 'Cerrado']);

        // Derivación F6-A hacia Bienestar: idempotente por clave_envio y sin filtrar notas privadas
        $claveEnvio = (string) Str::uuid();
        $payload = [
            'id_atencion' => $atencion, 'clave_envio' => $claveEnvio, 'area_destino' => 'Psicopedagogía',
            'motivo' => 'Desmotivación académica', 'resumen_academico' => 'Riesgo de inasistencia en cursos base.',
        ];
        $this->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), $payload)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount(DerivacionBienestarService::TABLA, 1);
        $derivacion = DB::table(DerivacionBienestarService::TABLA)->where('clave_envio', $claveEnvio)->sole();
        $this->assertSame('Remitida', $derivacion->estado);
        $this->assertSame('2026-12-01', $derivacion->fecha_limite);

        $casoBienestar = CasoBienestar::findOrFail($derivacion->id_caso_bienestar);
        $this->assertStringNotContainsString('Nota privada confidencial del tutor', $casoBienestar->descripcion);

        // Contrarreferencia F6-B anterior a la remisión se rechaza; fecha válida se registra
        $this->post(route('seguimiento-estudiante.derivaciones.contrarreferencia', [1001, $derivacion->id]), [
            'fecha_contrarreferencia' => '2026-11-15', 'recomendaciones' => 'Fecha inválida',
        ])->assertSessionHasErrors('fecha_contrarreferencia');
        $this->post(route('seguimiento-estudiante.derivaciones.contrarreferencia', [1001, $derivacion->id]), [
            'fecha_contrarreferencia' => '2026-11-18', 'recomendaciones' => 'Continuar acompañamiento en técnicas de estudio.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas(DerivacionBienestarService::TABLA, ['id' => $derivacion->id, 'estado' => 'Contrarreferida']);

        // Segunda derivación vencida -> scheduler la marca Vencida y permite cierre motivado sin F6-B ficticio
        $clave2 = (string) Str::uuid();
        $this->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), array_replace($payload, ['clave_envio' => $clave2]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $der2 = DB::table(DerivacionBienestarService::TABLA)->where('clave_envio', $clave2)->sole();
        DB::table(DerivacionBienestarService::TABLA)->where('id', $der2->id)->update(['fecha_limite' => '2026-11-15']);

        $this->artisan('seguimiento-estudiante:vigilar-seguimientos')->assertExitCode(0);
        $this->assertDatabaseHas(DerivacionBienestarService::TABLA, ['id' => $der2->id, 'estado' => 'Vencida']);

        $this->post(route('seguimiento-estudiante.derivaciones.cerrar', [1001, $der2->id]), [
            'motivo_cierre' => 'Estudiante no asistió a las citaciones de Bienestar',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas(DerivacionBienestarService::TABLA, [
            'id' => $der2->id, 'estado' => 'Cerrada sin respuesta', 'recomendaciones' => null, 'fecha_contrarreferencia' => null,
        ]);
    }
}
