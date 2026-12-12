<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CanalizacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class C3ContinuidadAutomaticaTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director20;

    private User $director21;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-20 10:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        DB::table('core.escuela_profesional')->insert([
            'id_escuela' => 21, 'id_facultad' => 10, 'codigo' => 'EP-OTR', 'nombre' => 'Otra Escuela', 'estado' => 'Activo',
        ]);
        DB::table('core.periodo_academico')->insert([
            'id_periodo' => 202601, 'codigo' => '2026-I', 'anio' => 2026,
            'tipo' => 'I', 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-07-15', 'numero_semanas' => 17, 'estado' => 'Cerrado',
        ]);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director 20']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Alumno Reserva']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Alumno Ausente']),
            array_replace($personaBase, ['id_persona' => 1006, 'numero_documento' => '70001006', 'nombres' => 'Director 21']),
            array_replace($personaBase, ['id_persona' => 1007, 'numero_documento' => '70001007', 'nombres' => 'Alumno Esc 21']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'dir20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'alures@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'aluaus@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 806, 'id_persona' => 1006, 'correo_institucional' => 'dir21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 807, 'id_persona' => 1007, 'correo_institucional' => 'alu21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert([
            array_replace($estBase, ['id_estudiante' => 1003, 'id_persona' => 1004, 'codigo_universitario' => 'E2026003']),
            array_replace($estBase, ['id_estudiante' => 1005, 'id_persona' => 1005, 'codigo_universitario' => 'E2026005']),
            array_replace($estBase, ['id_estudiante' => 1006, 'id_persona' => 1007, 'id_escuela' => 21, 'codigo_universitario' => 'E2026006']),
        ]);

        DB::table('core.docente')->insert([
            'id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo',
        ]);

        $this->director20 = User::factory()->create(['email' => 'dir20@example.test']);
        $this->director20->assignRole('director_escuela');
        $this->director21 = User::factory()->create(['email' => 'dir21@example.test']);
        $this->director21->assignRole('director_escuela');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->director20->id, 'id_persona' => 1003],
            ['id_usuario' => $this->director21->id, 'id_persona' => 1006],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            ['id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602],
            ['id_persona' => 1006, 'id_escuela' => 21, 'id_periodo' => 202602],
        ]);
    }

    public function test_cuatro_estados_automaticos_multi_escuela_multi_periodo_e_idempotencia(): void
    {
        // 1. Fuente incompleta (sin cronograma cerrado) -> POR_VERIFICAR y CERO casos abiertos
        $this->actingAs($this->director20)->post(route('seguimiento-estudiante.sat.continuidad.automatica', [20, 202602]), [
            'corte' => '2026-11-18',
        ])->assertRedirect()->assertSessionHasNoErrors();

        foreach ([1001, 1003, 1005] as $estId) {
            $this->assertDatabaseHas(ContinuidadService::REGISTROS, [
                'id_estudiante' => $estId, 'id_periodo' => 202602, 'estado' => 'POR_VERIFICAR', 'modo_registro' => 'AUTOMATICA',
            ]);
        }
        $this->assertDatabaseCount(ExpedienteLongitudinalService::CASOS, 0);

        // 2. Cronograma oficial cerrado, 1001 matriculado, 1003 con reserva oficial, 1005 y 1006 sin matrícula ni causa
        $crono = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $mat1001 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $crono, 'estado' => 'Matriculada',
            'registrado_por' => 801, 'registrada_en' => '2026-08-15 10:00:00-05',
        ], 'id_matricula');
        DB::table('gestion_matriculas.matricula_detalle')->insert([
            'id_matricula' => $mat1001, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ]);
        DB::table('gestion_matriculas.reserva_matricula')->insert([
            'id_estudiante' => 1003, 'id_periodo' => 202602, 'motivo' => 'Licencia médica acreditada', 'resolucion' => 'RES-MED-018',
            'registrada_en' => '2026-08-22 09:00:00-05',
        ]);

        // Despacho programado cubre escuelas 20 y 21 en período activo 202602 (no toca período cerrado 202601)
        $this->artisan('seguimiento-estudiante:evaluar-continuidad', ['--corte' => '2026-11-18'])->assertExitCode(0);

        $this->assertDatabaseHas(ContinuidadService::REGISTROS, ['id_estudiante' => 1001, 'id_periodo' => 202602, 'estado' => 'MATRICULADO', 'version' => 2]);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, [
            'id_estudiante' => 1003, 'id_periodo' => 202602, 'estado' => 'CAUSA_OFICIAL',
            'origen_causa' => 'gestion_matriculas.reserva_matricula', 'referencia_documento' => 'RES-MED-018',
        ]);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, ['id_estudiante' => 1005, 'id_periodo' => 202602, 'estado' => 'NO_MATRICULADO', 'version' => 2]);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, ['id_estudiante' => 1006, 'id_periodo' => 202602, 'estado' => 'NO_MATRICULADO', 'version' => 1]);

        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, [
            'id_estudiante' => 1005, 'id_escuela' => 20, 'clave' => 'CONT-202602', 'estado' => 'Pendiente de canalización',
        ]);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, [
            'id_estudiante' => 1006, 'id_escuela' => 21, 'clave' => 'CONT-202602', 'estado' => 'Pendiente de canalización',
        ]);
        $this->assertDatabaseMissing(ContinuidadService::REGISTROS, ['id_periodo' => 202601]);

        // Reprocesar exactamente el mismo corte no duplica versiones ni casos ni avisos
        $avisosAntes = DB::table('seguimiento_estudiante.tutoria_aviso')->count();
        $this->artisan('seguimiento-estudiante:evaluar-continuidad', ['--corte' => '2026-11-18'])->assertExitCode(0);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, ['id_estudiante' => 1005, 'id_periodo' => 202602, 'version' => 2]);
        $this->assertDatabaseCount(ExpedienteLongitudinalService::CASOS, 2);
        $this->assertSame($avisosAntes, DB::table('seguimiento_estudiante.tutoria_aviso')->count());

        // Canalizar caso de 1005 a Tutoría desde Coordinación
        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            'id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 20,
        ]);
        DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
            'id_docente' => 101, 'id_estudiante' => 1005, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-09-01', 'estado' => 'Activa', 'tipo' => 'Tutoria',
        ]);
        $caso1005 = DB::table(ExpedienteLongitudinalService::CASOS)->where(['id_estudiante' => 1005, 'clave' => 'CONT-202602'])->sole();
        app(CanalizacionService::class)->canalizar(1003, 20, 202602, (int) $caso1005->id);
        $this->assertDatabaseHas('seguimiento_estudiante.solicitud_estudiante', ['id_caso' => $caso1005->id, 'estado' => 'Pendiente']);

        // Clasificación de Continuidad no dispara por sí sola cálculo/medición oficial en Calidad
        $this->assertSame(0, DB::table('calidad.medicion_indicador')->count());
    }

    public function test_correccion_corte_reapertura_rectificacion_manual_y_recuperacion_tanda(): void
    {
        $crono = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');

        // Corte inicial 2026-11-18 -> 1005 NO_MATRICULADO (abre CONT-202602)
        $continuidad = app(ContinuidadService::class);
        $continuidad->despacharTanda(20, 202602, '2026-11-18', $this->director20);

        // Repetir revisión antigua (2026-11-17) falla, no altera estado vigente y registra observación rechazada en historial_json
        try {
            $continuidad->registrar(20, 202602, 1005, true, true, null, '2026-11-17 23:59:59', 'GestionMatriculas', $this->director20, ['modo_registro' => 'AUTOMATICA']);
            $this->fail('Debió rechazar observación anterior.');
        } catch (ValidationException) {
        }
        $reg1005 = DB::table(ContinuidadService::REGISTROS)->where(['id_estudiante' => 1005, 'id_periodo' => 202602])->sole();
        $this->assertSame('NO_MATRICULADO', $reg1005->estado);
        $this->assertSame(1, (int) $reg1005->version);
        $hist1005 = json_decode((string) $reg1005->historial_json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('OBSERVACION_ANTERIOR_RECHAZADA', $hist1005[0]['tipo']);

        // Corrección posterior: 1005 se matricula el 2026-11-19 -> caso pasa a Monitoreado
        $mat1005 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1005, 'id_periodo' => 202602, 'id_cronograma' => $crono, 'estado' => 'Matriculada',
            'registrado_por' => 801, 'registrada_en' => '2026-11-19 09:00:00-05',
        ], 'id_matricula');
        $det1005 = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $mat1005, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');

        $continuidad->despacharTanda(20, 202602, '2026-11-19', $this->director20);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, ['id_estudiante' => 1005, 'id_periodo' => 202602, 'estado' => 'MATRICULADO', 'version' => 2]);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, ['id_estudiante' => 1005, 'clave' => 'CONT-202602', 'estado' => 'Monitoreado']);

        // Nueva ausencia acreditada (retiro el 2026-11-20 antes del nuevo corte) -> caso Monitoreado pasa a Revisión requerida y avisa a Coordinación una vez
        DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $det1005)->update([
            'estado' => 'Retirado', 'retirado_en' => '2026-11-20 08:00:00-05',
        ]);
        $avisosAntes = DB::table('seguimiento_estudiante.tutoria_aviso')->where('id_persona', 1003)->count();
        $continuidad->despacharTanda(20, 202602, '2026-11-20', $this->director20);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, ['id_estudiante' => 1005, 'id_periodo' => 202602, 'estado' => 'NO_MATRICULADO', 'version' => 3]);
        $this->assertDatabaseHas(ExpedienteLongitudinalService::CASOS, ['id_estudiante' => 1005, 'clave' => 'CONT-202602', 'estado' => 'Revisión requerida']);
        $this->assertSame($avisosAntes + 1, DB::table('seguimiento_estudiante.tutoria_aviso')->where('id_persona', 1003)->count());

        // Rectificación manual exige motivo y referencia, y se conserva ante reintento con la misma revisión de fuente
        $this->actingAs($this->director20)->post(route('seguimiento-estudiante.sat.continuidad', [20, 202602]), [
            'id_estudiante' => 1005, 'fuente_completa' => 1, 'sin_causa_oficial' => 0,
            'causa_oficial' => 'Licencia especial', 'observado_en' => '2026-11-20T12:00', 'fuente' => 'Secretaría General',
        ])->assertSessionHasErrors('motivo_rectificacion');

        $this->post(route('seguimiento-estudiante.sat.continuidad', [20, 202602]), [
            'id_estudiante' => 1005, 'fuente_completa' => 1, 'sin_causa_oficial' => 0,
            'causa_oficial' => 'Licencia especial autorizada', 'observado_en' => '2026-11-20T12:00', 'fuente' => 'Secretaría General',
            'motivo_rectificacion' => 'Constancia de licencia aceptada', 'referencia_documento' => 'RD-LIC-077',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(ContinuidadService::REGISTROS, [
            'id_estudiante' => 1005, 'estado' => 'CAUSA_OFICIAL', 'modo_registro' => 'MANUAL', 'referencia_documento' => 'RD-LIC-077',
        ]);

        // Reintento automático con igual corte/revisión de fuente + recuperación ante interrupción de worker
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 90]);
        $tanda = $continuidad->despacharTanda(20, 202602, '2026-11-20', $this->director20);
        DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['attempts' => 1, 'reserved_at' => now()->timestamp - 95]);
        DB::table(ColaRecepcion::TRABAJOS)->where(['id_lote' => $tanda['id_lote'], 'version' => $tanda['version']])
            ->update(['reservado_hasta' => now()->subMinutes(10)]);
        $this->artisan('seguimiento-estudiante:recuperar-recepciones')->assertExitCode(0);
        DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['available_at' => now()->timestamp - 1]);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => ColaRecepcion::COLA, '--once' => true])->assertExitCode(0);

        $this->assertDatabaseHas(ColaRecepcion::TRABAJOS, ['id_lote' => $tanda['id_lote'], 'version' => $tanda['version'], 'estado' => 'Completado']);
        $this->assertDatabaseHas(ContinuidadService::REGISTROS, [
            'id_estudiante' => 1005, 'estado' => 'CAUSA_OFICIAL', 'modo_registro' => 'MANUAL', 'referencia_documento' => 'RD-LIC-077',
        ]);
        $this->actingAs($this->director20)->get(route('seguimiento-estudiante.sat.mostrar', [20, 202602]))
            ->assertOk()->assertSee('Última tanda (2026-11-20)');
    }
}
