<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\Sat\TrayectoriaService;
use App\Services\Portal\PortalSummary;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class FaseDosTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director;

    private User $profesor;

    private User $secretaria;

    private User $alumno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-19 12:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Secretaria']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'director@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'secretaria@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $this->director = User::factory()->create(['email' => 'director@example.test']);
        $this->director->assignRole('director_escuela');
        $this->profesor = User::factory()->create(['email' => 'profesor@example.test']);
        $this->profesor->assignRole('profesor');
        $this->secretaria = User::factory()->create(['email' => 'secretaria@example.test']);
        $this->secretaria->assignRole('secretaria');
        $this->alumno = User::factory()->create(['email' => 'alumno@example.test']);
        $this->alumno->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno->id, 'id_persona' => 1001],
            ['id_usuario' => $this->profesor->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director->id, 'id_persona' => 1003],
            ['id_usuario' => $this->secretaria->id, 'id_persona' => 1004],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            'id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            'id_persona' => 1004, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
    }

    public function test_solo_direccion_gestiona_sat_y_calcula_senales_sin_dar_verde_ante_evidencia_faltante(): void
    {
        $rutaSat = route('seguimiento-estudiante.sat.mostrar', [20, 202602]);
        $rutaAprobar = route('seguimiento-estudiante.sat.aprobar', [20, 202602]);
        $this->actingAs($this->profesor)->get($rutaSat)->assertForbidden();
        $this->actingAs($this->secretaria)->get($rutaSat)->assertForbidden();

        // Dos secciones para estudiante 1001 en 202602: 901 (solo nota FINAL -> SIN_INFORMACION) y 902 (completa crítica -> NEGRA)
        DB::table('core.seccion')->insert([
            'id_seccion' => 902, 'id_curso_plan' => 502, 'id_periodo' => 202602, 'codigo' => 'A', 'capacidad' => 30, 'estado' => 'Activa',
        ]);
        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $matricula = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada',
            'registrado_por' => 801, 'registrada_en' => '2026-08-15 10:00:00-05',
        ], 'id_matricula');
        $det901 = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $matricula, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');
        $det902 = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $matricula, 'id_seccion' => 902, 'estado' => 'Matriculado',
        ], 'id_detalle');

        $comp901Final = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Examen Final', 'orden' => 1, 'peso' => 100,
        ], 'id_componente');
        $comp902Parcial = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 902, 'nombre' => 'Parcial 1', 'orden' => 1, 'peso' => 100,
        ], 'id_componente');
        DB::table('gestion_matriculas.nota')->insert([
            ['id_detalle' => $det901, 'id_componente' => $comp901Final, 'valor' => 16, 'registrado_por' => 801, 'registrado_en' => '2026-11-15 10:00:00-05'],
            ['id_detalle' => $det902, 'id_componente' => $comp902Parcial, 'valor' => 7.5, 'registrado_por' => 801, 'registrado_en' => '2026-11-15 10:00:00-05'],
        ]);

        // Cargar y confirmar lotes de matrícula (3ra vez en 902) y asistencia (25% faltas en 902)
        $this->actingAs($this->secretaria);
        $this->subirYConfirmar('matriculas', "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,A,1\nE2026001,CP-502,A,3");
        $this->subirYConfirmar('asistencia', "student,course,section,total,absent\nE2026001,CP-502,A,20,5");

        $criterios = [
            'revision' => 0, 'fuente' => 'Acta Directoral 09-2026', 'corte' => '2026-11-18',
            'critica' => 8, 'preventiva' => 11, 'min_parciales' => 1, 'vigencia' => 30,
            'ausencia' => 20, 'repeticion_preventiva' => 2, 'repeticion_alta' => 2, 'repeticion_critica' => 3,
        ];
        $this->actingAs($this->director)->post($rutaAprobar, $criterios)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($rutaAprobar, $criterios)->assertSessionHasErrors('revision');

        // 901 solo tiene Examen Final -> no hay parciales -> SIN_INFORMACION (no VERDE)
        $this->assertDatabaseHas(CorteSat::EVALUACIONES, ['id_estudiante' => 1001, 'id_seccion' => 901, 'nivel' => 'SIN_INFORMACION']);
        // 902 tiene Parcial 7.5 (ROJA), Asistencia 25% (AMARILLA) y 3ra vez (NEGRA) -> consolidado NEGRA
        $this->assertDatabaseHas(CorteSat::EVALUACIONES, ['id_estudiante' => 1001, 'id_seccion' => 902, 'nivel' => 'NEGRA']);

        // Alertas unificadas en alerta_sat visibles para PortalSummary y alumno
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'id_seccion' => 902, 'senal' => 'NOTAS', 'estado' => 'Abierta']);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'id_seccion' => 902, 'senal' => 'ASISTENCIA', 'estado' => 'Abierta']);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'id_seccion' => 902, 'senal' => 'CRITICA', 'estado' => 'Abierta']);

        $bandeja = app(PortalSummary::class)->agenda($this->director, 'director_escuela', [
            ['code' => 'SES', 'name' => 'Seguimiento', 'url' => route('seguimiento-estudiante.index'), 'icon' => ''],
        ], null)['items'];
        $this->assertSame(3, collect($bandeja)->firstWhere('title', 'Alertas académicas abiertas')['value']);

        $this->actingAs($this->alumno)->get(route('seguimiento-estudiante.expediente', 1001))
            ->assertOk()->assertSee('Alertas abiertas: 3');
    }

    public function test_reclasificacion_reabre_revision_si_cambia_evidencia_y_cierra_si_se_regulariza(): void
    {
        DB::table('core.docente')->insert([
            'id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo',
        ]);
        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            'id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
            'id_docente' => 101, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-10-01',
        ]);

        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $matricula = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada',
            'registrado_por' => 801, 'registrada_en' => '2026-08-15 10:00:00-05',
        ], 'id_matricula');
        $detalle = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $matricula, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');
        $parcial = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Parcial 1', 'orden' => 1, 'peso' => 100,
        ], 'id_componente');
        DB::table('gestion_matriculas.nota')->insert([
            'id_detalle' => $detalle, 'id_componente' => $parcial, 'valor' => 9.5, 'registrado_por' => 801, 'registrado_en' => '2026-11-15 10:00:00-05',
        ]);

        $this->actingAs($this->secretaria);
        $this->subirYConfirmar('matriculas', "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,A,1");
        $this->subirYConfirmar('asistencia', "student,course,section,total,absent\nE2026001,CP-501,A,20,1");

        $this->actingAs($this->director)->post(route('seguimiento-estudiante.sat.aprobar', [20, 202602]), [
            'revision' => 0, 'fuente' => 'RD-SAT-2026', 'corte' => '2026-11-19',
            'critica' => 8, 'preventiva' => 11, 'min_parciales' => 1, 'vigencia' => 30,
            'ausencia' => 20, 'repeticion_preventiva' => 2, 'repeticion_alta' => 2, 'repeticion_critica' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $alerta = DB::table(CorteSat::ALERTAS)->where('senal', 'NOTAS')->sole();
        app(CorteSat::class)->procesar(20, 202602);
        $this->assertDatabaseCount(CorteSat::EVALUACIONES, 1);

        // Tutor ve la alerta en el expediente
        $this->actingAs($this->profesor)->get(route('seguimiento-estudiante.expediente', 1001))
            ->assertOk()->assertSee('SAT_NOTAS')->assertSee('9.5');

        // Dirección atiende la alerta
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.sat.resolver', [20, 202602, $alerta->id_alerta]), [
            'estado' => 'Atendida', 'motivo' => 'Citado a consejería por rendimiento', 'evaluacion' => $alerta->id_evaluacion,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Secretaría corrige nota a 7.0 -> el recálculo automático marca requiere_revision y reabre la alerta
        $this->actingAs($this->secretaria);
        $this->subirYConfirmar('notas', "registration,unit,value\nDETALLE:{$detalle},Parcial 1,7", 'reemplazar');
        $this->assertDatabaseHas(CorteSat::ALERTAS, [
            'id_alerta' => $alerta->id_alerta, 'estado' => 'Abierta', 'requiere_revision' => true, 'valor_detectado' => 7.00,
        ]);
        $this->assertDatabaseCount(CorteSat::EVALUACIONES, 2);

        // Secretaría rectifica nota a 14 -> el recálculo pasa la sección a VERDE y cierra la alerta
        $this->subirYConfirmar('notas', "registration,unit,value\nDETALLE:{$detalle},Parcial 1,14", 'reemplazar', 'Corrección de acta abierta');
        $this->assertDatabaseHas(CorteSat::EVALUACIONES, ['id_estudiante' => 1001, 'id_seccion' => 901, 'nivel' => 'VERDE']);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_alerta' => $alerta->id_alerta, 'estado' => 'Cerrada', 'requiere_revision' => false]);
    }

    public function test_trayectoria_continuidad_y_expediente_longitudinal(): void
    {
        DB::table('core.periodo_academico')->insert([
            ['id_periodo' => 202501, 'codigo' => '2025-I', 'anio' => 2025, 'tipo' => 'I', 'fecha_inicio' => '2025-03-01', 'fecha_fin' => '2025-07-15', 'numero_semanas' => 17, 'estado' => 'Cerrado'],
            ['id_periodo' => 202601, 'codigo' => '2026-I', 'anio' => 2026, 'tipo' => 'I', 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-07-15', 'numero_semanas' => 17, 'estado' => 'Cerrado'],
        ]);
        $cron25 = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202501, 'tipo' => 'Regular', 'fecha_inicio' => '2025-02-01', 'fecha_fin' => '2025-02-28',
        ], 'id_cronograma');
        $cron26 = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202601, 'tipo' => 'Regular', 'fecha_inicio' => '2026-02-01', 'fecha_fin' => '2026-02-28',
        ], 'id_cronograma');
        $sec25 = DB::table('core.seccion')->insertGetId([
            'id_curso_plan' => 501, 'id_periodo' => 202501, 'codigo' => 'A', 'capacidad' => 30, 'estado' => 'Cerrada',
        ], 'id_seccion');
        $sec26 = DB::table('core.seccion')->insertGetId([
            'id_curso_plan' => 501, 'id_periodo' => 202601, 'codigo' => 'A', 'capacidad' => 30, 'estado' => 'Cerrada',
        ], 'id_seccion');
        $mat25 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202501, 'id_cronograma' => $cron25, 'estado' => 'Matriculada', 'registrado_por' => 801,
        ], 'id_matricula');
        $mat26 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202601, 'id_cronograma' => $cron26, 'estado' => 'Matriculada', 'registrado_por' => 801,
        ], 'id_matricula');
        DB::table('gestion_matriculas.matricula_detalle')->insert([
            ['id_matricula' => $mat25, 'id_seccion' => $sec25, 'estado' => 'Matriculado', 'nota_final' => 8.0],
            ['id_matricula' => $mat26, 'id_seccion' => $sec26, 'estado' => 'Matriculado', 'nota_final' => 13.0],
        ]);

        // Repetición cerrada como aprobada -> EN_RECUPERACION
        $resultado = app(TrayectoriaService::class)->evaluar(20, 202602, 1001);
        $this->assertSame('EN_RECUPERACION', $resultado['clasificacion']);
        $this->assertDatabaseHas(TrayectoriaService::TABLA, ['id_estudiante' => 1001, 'id_periodo' => 202602, 'clasificacion' => 'EN_RECUPERACION']);

        $continuidad = app(ContinuidadService::class);
        // Consulta incompleta sin matrícula en 202602 -> POR_VERIFICAR y sin abrir caso CONT-202602
        $reg1 = $continuidad->registrar(20, 202602, 1001, false, true, null, '2026-11-18 10:00:00', 'GestionMatriculas', $this->director);
        $this->assertSame('POR_VERIFICAR', $reg1->estado);
        $this->assertDatabaseCount(ExpedienteLongitudinalService::CASOS, 0);

        // Observación anterior en fecha -> rechazada sin retroceder historial
        try {
            $continuidad->registrar(20, 202602, 1001, true, true, null, '2026-11-17 09:00:00', 'GestionMatriculas', $this->director);
            $this->fail('Debió rechazar observación desfasada.');
        } catch (ValidationException) {
        }

        // Consulta completa sin causa oficial -> NO_MATRICULADO y abre caso único CONT-202602
        $reg2 = $continuidad->registrar(20, 202602, 1001, true, true, null, '2026-11-19 10:00:00', 'GestionMatriculas', $this->director);
        $this->assertSame('NO_MATRICULADO', $reg2->estado);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, [
            'id_estudiante' => 1001, 'clave' => 'CONT-202602', 'estado' => 'Pendiente de canalización',
        ]);
        // Repetir es idempotente y mantiene un único caso
        $continuidad->registrar(20, 202602, 1001, true, true, null, '2026-11-19 11:00:00', 'GestionMatriculas', $this->director);
        $this->assertDatabaseCount(ExpedienteLongitudinalService::CASOS, 1);

        // Cierre del expediente longitudinal cierra el caso pendiente e impide nuevas mutaciones hasta rectificar
        $exp = DB::table(ExpedienteLongitudinalService::TABLA)->where('id_estudiante', 1001)->first();
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.sat.expediente', [20, 202602, 1001]), [
            'accion' => 'cerrar', 'revision' => $exp->version, 'motivo' => 'Egreso o retiro definitivo acreditado', 'respaldo' => 'RD-088-2026',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas(ExpedienteLongitudinalService::TABLA, ['id_estudiante' => 1001, 'ciclo' => 'CERRADO']);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, ['id_estudiante' => 1001, 'clave' => 'CONT-202602', 'estado' => 'Cerrado']);

        try {
            $continuidad->registrar(20, 202602, 1001, true, false, 'Reserva', '2026-11-19 12:00:00', 'GestionMatriculas', $this->director);
            $this->fail('Debió bloquear mutación en expediente cerrado.');
        } catch (ValidationException) {
        }

        $expCerrado = DB::table(ExpedienteLongitudinalService::TABLA)->where('id_estudiante', 1001)->first();
        $this->post(route('seguimiento-estudiante.sat.expediente', [20, 202602, 1001]), [
            'accion' => 'rectificar', 'revision' => $expCerrado->version, 'motivo' => 'Reincorporación autorizada por rectorado', 'respaldo' => 'RR-012-2026',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas(ExpedienteLongitudinalService::TABLA, ['id_estudiante' => 1001, 'ciclo' => 'ACTIVO']);
    }

    private function subirYConfirmar(string $tipo, string $csv, string $decision = 'confirmar', ?string $motivoRectificacion = null): void
    {
        $payload = [
            'ambito' => '20-202602',
            'tipo' => $tipo,
            'referencia' => 'Lote-'.$tipo,
            'fecha_corte' => '2026-11-18',
            'archivo' => UploadedFile::fake()->createWithContent($tipo.'.csv', $csv),
        ];
        if ($motivoRectificacion !== null) {
            $payload['motivo_rectificacion'] = $motivoRectificacion;
        }
        $this->post(route('seguimiento-estudiante.secretaria.lotes.guardar'), $payload)->assertRedirect();
        $lote = DB::table('seguimiento_estudiante.recepcion_lote')->where('tipo', $tipo)->value('id_lote');
        $version = DB::table('seguimiento_estudiante.recepcion_revision')->where('id_lote', $lote)->max('version');
        $this->post(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$lote, $version]), ['decision' => $decision])
            ->assertRedirect()->assertSessionHasNoErrors();
    }
}
