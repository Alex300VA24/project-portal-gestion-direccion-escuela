<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\Bienestar\Models\CasoBienestar;
use App\Modules\Calidad\Services\IndicatorEngine;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Indicadores\IndicadoresSeguimientoService;
use App\Modules\SeguimientoEstudiante\Services\Informes\InformeF7Service;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionAutomaticaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CanalizacionService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class FaseSeisIntegracionTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director20;

    private User $director21;

    private User $secretaria;

    private User $tutor1;

    private User $alumno1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-16 08:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $escBase = (array) DB::table('core.escuela_profesional')->where('id_escuela', 20)->first();
        DB::table('core.escuela_profesional')->insert(array_replace($escBase, [
            'id_escuela' => 21, 'codigo' => 'ESC21', 'nombre' => 'Escuela Secundaria 21',
        ]));

        $perBase = (array) DB::table('core.periodo_academico')->where('id_periodo', 202602)->first();
        DB::table('core.periodo_academico')->insert(array_replace($perBase, [
            'id_periodo' => 202601, 'codigo' => '2026-I', 'tipo' => 'I', 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-07-31', 'estado' => 'Cerrado',
        ]));

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director 20']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Director 21']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Secretaria 20']),
            array_replace($personaBase, ['id_persona' => 1006, 'numero_documento' => '70001006', 'nombres' => 'Alumno Esc 21']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'dir20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'dir21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'sec20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 806, 'id_persona' => 1006, 'correo_institucional' => 'est21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert(array_replace($estBase, [
            'id_estudiante' => 1006, 'id_persona' => 1006, 'id_escuela' => 21, 'codigo_universitario' => 'E2026006',
        ]));

        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
        ]);

        $this->director20 = User::factory()->create(['email' => 'dir20@example.test']);
        $this->director20->assignRole('director_escuela');
        $this->director21 = User::factory()->create(['email' => 'dir21@example.test']);
        $this->director21->assignRole('director_escuela');
        $this->secretaria = User::factory()->create(['email' => 'sec20@example.test']);
        $this->secretaria->assignRole('secretaria');
        $this->tutor1 = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->tutor1->assignRole('profesor');
        $this->alumno1 = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumno1->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno1->id, 'id_persona' => 1001],
            ['id_usuario' => $this->tutor1->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director20->id, 'id_persona' => 1003],
            ['id_usuario' => $this->director21->id, 'id_persona' => 1004],
            ['id_usuario' => $this->secretaria->id, 'id_persona' => 1005],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            ['id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602],
            ['id_persona' => 1004, 'id_escuela' => 21, 'id_periodo' => 202602],
        ]);
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            'id_persona' => 1005, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            'id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 10,
        ]);
    }

    public function test_pa6_1_recorrido_integral_multi_escuela_multi_periodo_y_api_fl38(): void
    {
        // Matrícula vigente y parcial de 1001 en Escuela 20 / Período 202602
        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $mat1 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada',
            'registrado_por' => 805, 'registrada_en' => '2026-08-15 10:00:00-05',
        ], 'id_matricula');
        $det1 = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $mat1, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');
        $comp = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Parcial 1', 'orden' => 1, 'peso' => 100,
        ], 'id_componente');
        DB::table('gestion_matriculas.nota')->insert([
            'id_detalle' => $det1, 'id_componente' => $comp, 'valor' => 6.5, 'registrado_por' => 805, 'registrado_en' => '2026-11-15 10:00:00-05',
        ]);

        // 1. Secretaría sube y confirma lote CSV de matrícula y asistencia
        $this->actingAs($this->secretaria);
        $this->subirYConfirmar('matriculas', "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,A,1");
        $this->subirYConfirmar('asistencia', "student,course,section,total,absent\nE2026001,CP-501,A,20,1");

        // 2. Dirección 20 aprueba criterio SAT y se dispara corte -> alerta ROJA
        $this->actingAs($this->director20)->post(route('seguimiento-estudiante.sat.aprobar', [20, 202602]), [
            'revision' => 0, 'fuente' => 'RD-20-2026', 'corte' => '2026-11-16',
            'critica' => 8, 'preventiva' => 11, 'min_parciales' => 1, 'vigencia' => 30,
            'ausencia' => 20, 'repeticion_preventiva' => 2, 'repeticion_alta' => 2, 'repeticion_critica' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $alerta = DB::table(CorteSat::ALERTAS)->where(['id_estudiante' => 1001, 'id_periodo' => 202602, 'senal' => 'NOTAS'])->sole();

        // 3. Dirección atiende alerta, asigna tutor automático y canaliza caso longitudinal
        $this->post(route('seguimiento-estudiante.sat.resolver', [20, 202602, $alerta->id_alerta]), [
            'estado' => 'Atendida', 'motivo' => 'Riesgo detectado en primer parcial', 'evaluacion' => $alerta->id_evaluacion,
        ])->assertRedirect()->assertSessionHasNoErrors();

        app(AsignacionAutomaticaService::class)->ejecutarConfirmada(1003, $this->director20->id, 20, 202602);
        $casoId = DB::table(ExpedienteLongitudinalService::CASOS)->insertGetId([
            'clave' => 'E2E-202602', 'id_estudiante' => 1001, 'id_escuela' => 20, 'id_periodo' => 202602,
            'origen' => 'SAT', 'tipo' => 'Tutoria', 'estado' => 'Pendiente de canalización',
        ]);
        $solId = app(CanalizacionService::class)->canalizar(1003, 20, 202602, $casoId);

        // 4. Tutor programa cita, registra F5, abre seguimiento y deriva F6-A hacia Bienestar
        DB::table('seguimiento_estudiante.tipo_atencion')->insert(['nombre' => 'Tutoría']);
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.solicitudes.tutoria.programar', [1001, $solId]), [
            'fecha_hora' => '2026-11-16T09:00', 'duracion_minutos' => 30, 'modalidad' => 'PRESENCIAL',
            'lugar' => 'Oficina 1', 'nota' => 'Atención canalizada desde SAT', 'version' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2026-11-16 10:00', 'America/Lima'));
        $this->post(route('seguimiento-estudiante.solicitudes.tutoria.resolver', [1001, $solId, 'registrar']), [
            'asistencia' => 'ASISTIO', 'actividad' => 'Plan de recuperación', 'acuerdos' => 'Asistir a tutorías semanales', 'version' => 2,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $atencionId = DB::table('seguimiento_estudiante.atencion')->where('id_solicitud', $solId)->value('id_atencion');
        $this->post(route('seguimiento-estudiante.seguimientos.abrir', 1001), [
            'id_periodo' => 202602, 'objetivo' => 'Subir nota en segundo parcial', 'proxima_revision' => '2026-11-30', 'id_atencion' => $atencionId,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), [
            'id_atencion' => $atencionId, 'clave_envio' => (string) Str::uuid(), 'area_destino' => 'Psicopedagogía',
            'motivo' => 'Bajo rendimiento persistente', 'resumen_academico' => 'Requiere orientación de estudio.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, CasoBienestar::count());

        // 5. F7 Tutoría -> recibido y consolidado con mejora en Calidad + sincronización de indicadores M01.04
        $f7 = app(InformeF7Service::class);
        $fuente = $f7->fuenteEvidencia(101, 20, 202602, 'Tutoria', '2026-11-01', '2026-11-20');
        $f7Id = $f7->guardar($this->tutor1, 1002, 20, 202602, 'Tutoria', [
            'fecha_desde' => '2026-11-01', 'fecha_hasta' => '2026-11-20',
            'antecedentes' => 'Seguimiento E2E', 'objetivos' => 'Recuperación', 'resultados' => '1 atendida', 'conclusiones' => 'Favorable',
            'huella_esperada' => $fuente['huella'],
        ], true);
        $f7->revisar($this->director20, 1003, $f7Id, 'Recibido');
        $consolidado = $f7->consolidar($this->director20, 1003, 20, 202602, 'General', [
            'titulo' => 'Mejora integral E2E', 'descripcion' => 'Plan preventivo',
            'hallazgo' => 'Desaprobación en primer parcial', 'accion_descripcion' => 'Taller de hábitos',
            'fecha_limite' => '2026-12-20', 'id_user_responsable' => $this->director20->id,
        ]);
        $this->assertNotNull($consolidado->id_plan_mejora);

        DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $det1)->update(['nota_final' => 14]);
        DB::table('gestion_matriculas.acta_notas')->updateOrInsert(['id_seccion' => 901], ['estado' => 'Cerrada', 'cerrada_en' => now()]);
        $meds = collect(app(IndicadoresSeguimientoService::class)->sincronizarACalidad($this->director20, 20, 202602, '2026'))->keyBy('codigo');
        $this->assertSame(IndicatorEngine::CALCULATED, $meds['M01.04/PG-I5']['state']);

        $this->assertSame(0.0, $meds['M01.04/PG-I5']['value']);
        DB::table('seguimiento_estudiante.solicitud_estudiante')->insert([
            ['id_estudiante' => 1001, 'id_periodo' => 202601, 'tipo' => 'Tutoria', 'asunto' => 'Anterior', 'estado' => 'Pendiente'],
            ['id_estudiante' => 1001, 'id_periodo' => 202602, 'tipo' => 'Tutoria', 'asunto' => 'Actual', 'estado' => 'Pendiente'],
        ]);

        // Aislamiento entre escuelas: Director 20 NO accede al expediente 1006 (Escuela 21) ni Director 21 al 1001
        $this->actingAs($this->director20)->get(route('seguimiento-estudiante.expediente', 1006))->assertNotFound();
        $this->actingAs($this->director21)->get(route('seguimiento-estudiante.expediente', 1001))->assertNotFound();

        // FL-38 API coherente con portal y revocación inmediata en la misma sesión
        $this->actingAs($this->director20)->getJson('/api/seguimiento-estudiante')
            ->assertOk()
            ->assertJsonPath('expedientes_visibles', 1)
            ->assertJsonPath('persona_id', 1003)
            ->assertJsonPath('solicitudes_pendientes', 1);

        DB::table('seguimiento_estudiante.coordinacion_ambito')->where(['id_persona' => 1003, 'id_escuela' => 20])->delete();
        $this->actingAs($this->director20)->getJson('/api/seguimiento-estudiante')
            ->assertOk()
            ->assertJsonPath('expedientes_visibles', 0);
    }

    public function test_pa6_2_y_pa6_3_compatibilidad_avisos_fl37_scheduler_y_cola_database(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 90]);
        $this->travelTo(Carbon::parse('2026-11-18 08:00', 'America/Lima'));

        // Verificar que la tarea programada de recordatorios está debida en el scheduler a las 08:00 Lima
        $debidas = collect(app(Schedule::class)->dueEvents(app()))->pluck('command');
        $this->assertTrue($debidas->contains(fn (?string $cmd) => str_contains((string) $cmd, 'seguimiento-estudiante:recordatorios')));

        // Datos legados previos: tutoría activa + cita programada mañana
        $asignacion = DB::table('seguimiento_estudiante.tutor_asignacion')->insertGetId([
            'id_estudiante' => 1001, 'id_docente' => 101, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-10-15',
        ], 'id_asignacion');
        $tipo = DB::table('seguimiento_estudiante.tipo_atencion')->insertGetId(['nombre' => 'Tutoría'], 'id_tipo_atencion');
        $sol = DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'tipo' => 'Tutoria', 'asunto' => 'Cita previa', 'estado' => 'Programada',
        ], 'id_solicitud');
        DB::table('seguimiento_estudiante.atencion')->insert([
            'id_asignacion' => $asignacion, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $sol,
            'fecha_hora' => '2026-11-19T10:00:00-05:00', 'duracion_minutos' => 30,
        ]);

        // Despacho en cola database y ejecución vía worker (FL-37 / PA6.3)
        $this->artisan('seguimiento-estudiante:recordatorios')->assertExitCode(0);
        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'seguimiento-estudiante', '--once' => true])
            ->assertExitCode(0);
        $this->assertDatabaseCount('seguimiento_estudiante.tutoria_aviso', 1);

        // Si se cancela la cita, una nueva corrida no duplica ni genera aviso para el turno cancelado
        DB::table('seguimiento_estudiante.solicitud_estudiante')->where('id_solicitud', $sol)->update(['estado' => 'Cancelada']);
        $this->artisan('seguimiento-estudiante:recordatorios')->assertExitCode(0);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'seguimiento-estudiante', '--once' => true])
            ->assertExitCode(0);
        $this->assertDatabaseCount('seguimiento_estudiante.tutoria_aviso', 1);
    }

    private function subirYConfirmar(string $tipo, string $csv): void
    {
        $archivo = UploadedFile::fake()->createWithContent("{$tipo}.csv", $csv);
        $this->post(route('seguimiento-estudiante.secretaria.lotes.guardar'), [
            'ambito' => '20-202602', 'tipo' => $tipo, 'fecha_corte' => '2026-11-16',
            'archivo' => $archivo, 'referencia' => 'ACTA-E2E-'.$tipo,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $lote = DB::table('seguimiento_estudiante.recepcion_lote')->where('tipo', $tipo)->orderByDesc('id_lote')->value('id_lote');
        $this->post(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$lote, 1]), [
            'decision' => 'confirmar',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }
}
