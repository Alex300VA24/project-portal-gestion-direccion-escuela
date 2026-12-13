<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\GestionMatriculas\Services\NotasSeccion;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\TrayectoriaService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class C2FuentesCortesYRecalculoTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director;

    private User $secretaria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-18 12:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Secretaria']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Alumno Tres']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'director@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'secretaria@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'alumno3@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);
        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert(array_replace($estBase, [
            'id_estudiante' => 1003, 'id_persona' => 1005, 'codigo_universitario' => 'E2026003',
        ]));

        $this->director = User::factory()->create(['email' => 'director@example.test']);
        $this->director->assignRole('director_escuela');
        $this->secretaria = User::factory()->create(['email' => 'secretaria@example.test']);
        $this->secretaria->assignRole('secretaria');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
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

    public function test_nota_directa_en_matriculas_dispara_recalculo_y_recuperacion_sin_csv(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 90]);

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

        $compParcial = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Parcial 1', 'orden' => 1, 'peso' => 50,
        ], 'id_componente');
        $compFinal = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Examen Final', 'orden' => 2, 'peso' => 50,
        ], 'id_componente');

        // Asistencia suficiente al corte para que el resultado dependa de las notas oficiales
        DB::table('gestion_matriculas.asistencia')->insert([
            ['id_detalle' => $detalle, 'fecha' => '2026-11-10', 'estado' => 'Presente'],
            ['id_detalle' => $detalle, 'fecha' => '2026-11-12', 'estado' => 'Presente'],
            ['id_detalle' => $detalle, 'fecha' => '2026-11-14', 'estado' => 'Presente'],
        ]);

        // Aprobar criterio SAT al 2026-11-18
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.sat.aprobar', [20, 202602]), [
            'revision' => 0, 'fuente' => 'RD-SAT-C2', 'corte' => '2026-11-18',
            'critica' => 8, 'preventiva' => 11, 'min_parciales' => 1, 'vigencia' => 30,
            'ausencia' => 20, 'repeticion_preventiva' => 2, 'repeticion_alta' => 2, 'repeticion_critica' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Cambio directo en Gestión de Matrículas (sin CSV): Parcial 1 = 7.5
        app(NotasSeccion::class)->guardar(901, [$detalle => [$compParcial => 7.5]], 801);

        $loteDirecto = DB::table('seguimiento_estudiante.recepcion_lote')
            ->where(['id_escuela' => 20, 'id_periodo' => 202602, 'tipo' => 'matriculas_directo'])
            ->sole();
        $this->assertDatabaseHas(ColaRecepcion::TRABAJOS, ['id_lote' => $loteDirecto->id_lote, 'version' => 1, 'estado' => 'Pendiente']);

        // Simular caída de worker y recuperación antes de procesar una sola vez
        DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['attempts' => 1, 'reserved_at' => now()->timestamp - 95]);
        DB::table(ColaRecepcion::TRABAJOS)->where(['id_lote' => $loteDirecto->id_lote, 'version' => 1])
            ->update(['reservado_hasta' => now()->subMinutes(10)]);
        $this->artisan('seguimiento-estudiante:recuperar-recepciones')->assertExitCode(0);
        DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['available_at' => now()->timestamp - 1]);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => ColaRecepcion::COLA, '--once' => true])->assertExitCode(0);

        $this->assertDatabaseHas(ColaRecepcion::ITEMS, ['id_lote' => $loteDirecto->id_lote, 'version' => 1, 'id_estudiante' => 1001, 'estado' => 'Procesado']);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'id_seccion' => 901, 'senal' => 'NOTAS', 'estado' => 'Abierta', 'valor_detectado' => 7.50]);

        // Corrección directa en Matrículas (Parcial 1 = 15, Examen Final = 16) cierra alerta y actualiza situacion_academica sin CSV
        app(NotasSeccion::class)->guardar(901, [$detalle => [$compParcial => 15, $compFinal => 16]], 801);
        DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['available_at' => now()->timestamp - 1]);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => ColaRecepcion::COLA, '--once' => true])->assertExitCode(0);

        $this->assertDatabaseHas(CorteSat::EVALUACIONES, ['id_estudiante' => 1001, 'id_seccion' => 901, 'nivel' => 'VERDE']);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'id_seccion' => 901, 'senal' => 'NOTAS', 'estado' => 'Cerrada']);
        $this->assertDatabaseHas('seguimiento_estudiante.situacion_academica', ['id_estudiante' => 1001, 'id_periodo' => 202602, 'promedio_ponderado' => 15.50]);
        $this->assertDatabaseHas(TrayectoriaService::TABLA, ['id_estudiante' => 1001, 'id_periodo' => 202602]);

        // Lotes internos directos no contaminan el listado visible de Secretaría
        $this->actingAs($this->secretaria)->get(route('seguimiento-estudiante.secretaria.lotes.index'))
            ->assertOk()->assertDontSee('SECCION-901');
    }

    public function test_rectificacion_csv_que_retira_alumno_recalcula_su_corte_y_asistencia_respeta_corte_y_cobertura(): void
    {
        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $mat1001 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada',
            'registrado_por' => 801, 'registrada_en' => '2026-08-15 10:00:00-05',
        ], 'id_matricula');
        $mat1003 = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1003, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada',
            'registrado_por' => 801, 'registrada_en' => '2026-08-15 10:00:00-05',
        ], 'id_matricula');
        $det1001 = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $mat1001, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');
        $det1003 = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $mat1003, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');
        $parcial = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Parcial 1', 'orden' => 1, 'peso' => 100,
        ], 'id_componente');
        DB::table('gestion_matriculas.nota')->insert([
            ['id_detalle' => $det1001, 'id_componente' => $parcial, 'valor' => 15, 'registrado_por' => 801, 'registrado_en' => '2026-11-15 10:00:00-05'],
            ['id_detalle' => $det1003, 'id_componente' => $parcial, 'valor' => 15, 'registrado_por' => 801, 'registrado_en' => '2026-11-15 10:00:00-05'],
        ]);

        // Asistencia de 1001: solo 1 marca hasta el corte (2026-11-18) y 4 marcas POSTERIORES al corte (2026-11-20..23)
        // Asistencia de 1003: completa hasta el corte (3 presentes)
        DB::table('gestion_matriculas.asistencia')->insert([
            ['id_detalle' => $det1001, 'fecha' => '2026-11-12', 'estado' => 'Presente'],
            ['id_detalle' => $det1001, 'fecha' => '2026-11-20', 'estado' => 'Falta'],
            ['id_detalle' => $det1001, 'fecha' => '2026-11-21', 'estado' => 'Falta'],
            ['id_detalle' => $det1001, 'fecha' => '2026-11-22', 'estado' => 'Presente'],
            ['id_detalle' => $det1001, 'fecha' => '2026-11-23', 'estado' => 'Presente'],
            ['id_detalle' => $det1003, 'fecha' => '2026-11-10', 'estado' => 'Presente'],
            ['id_detalle' => $det1003, 'fecha' => '2026-11-12', 'estado' => 'Presente'],
            ['id_detalle' => $det1003, 'fecha' => '2026-11-14', 'estado' => 'Presente'],
        ]);

        $this->actingAs($this->director)->post(route('seguimiento-estudiante.sat.aprobar', [20, 202602]), [
            'revision' => 0, 'fuente' => 'RD-SAT-C2', 'corte' => '2026-11-18',
            'critica' => 8, 'preventiva' => 11, 'min_parciales' => 1, 'vigencia' => 30,
            'ausencia' => 20, 'repeticion_preventiva' => 2, 'repeticion_alta' => 2, 'repeticion_critica' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Lote matrículas v1 con ambos alumnos (1003 marcado con 3ra matrícula) -> abre CRITICA para 1003; 1001 queda SIN_INFORMACION por cobertura parcial de asistencia (1 marca en corte)
        $this->actingAs($this->secretaria);
        $this->subirYConfirmar('matriculas', "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,A,1\nE2026003,CP-501,A,3");

        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1003, 'id_seccion' => 901, 'senal' => 'CRITICA', 'estado' => 'Abierta']);
        $this->assertDatabaseHas(CorteSat::EVALUACIONES, ['id_estudiante' => 1001, 'id_seccion' => 901, 'nivel' => 'SIN_INFORMACION']);
        $this->assertDatabaseMissing(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'senal' => 'ASISTENCIA']);

        // Rectificación v2 que retira a 1003 del CSV -> encola unión [1001, 1003] -> recalcula 1003 (1 vez en Matrículas) y cierra CRITICA
        $this->subirYConfirmar('matriculas', "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,A,1", 'confirmar', 'Corrección de padrón retirando fila errónea');
        $lote = DB::table('seguimiento_estudiante.recepcion_lote')->where('tipo', 'matriculas')->value('id_lote');
        $this->assertDatabaseHas(ColaRecepcion::ITEMS, ['id_lote' => $lote, 'version' => 2, 'id_estudiante' => 1003, 'estado' => 'Procesado']);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1003, 'id_seccion' => 901, 'senal' => 'CRITICA', 'estado' => 'Cerrada']);

        // Completar cobertura de asistencia para 1001 dentro del corte (ahora 3 marcas <= 2026-11-18 con 2 faltas = 66.7%) -> habilita ASISTENCIA
        DB::table('gestion_matriculas.asistencia')->insert([
            ['id_detalle' => $det1001, 'fecha' => '2026-11-15', 'estado' => 'Falta'],
            ['id_detalle' => $det1001, 'fecha' => '2026-11-16', 'estado' => 'Falta'],
        ]);
        app(CorteSat::class)->procesar(20, 202602, 1001);
        $this->assertDatabaseHas(CorteSat::ALERTAS, ['id_estudiante' => 1001, 'id_seccion' => 901, 'senal' => 'ASISTENCIA', 'estado' => 'Abierta']);
    }

    public function test_contrato_matriculas_distingue_fuente_incompleta_indisponible_y_consulta_vacia_completa(): void
    {
        $puente = app(MatriculasParaRecepcion::class);

        // Escuela inexistente -> fuente indisponible
        $indisponible = $puente->padronCorteContinuidad(999, 202602, '2026-11-18');
        $this->assertFalse($indisponible['fuente_disponible']);
        $this->assertFalse($indisponible['fuente_completa']);

        // Sin cronograma -> disponible pero incompleta
        $sinCrono = $puente->padronCorteContinuidad(20, 202602, '2026-11-18');
        $this->assertTrue($sinCrono['fuente_disponible']);
        $this->assertFalse($sinCrono['fuente_completa']);

        // Cronograma aún abierto al corte -> incompleta
        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-25',
        ], 'id_cronograma');
        $abierto = $puente->padronCorteContinuidad(20, 202602, '2026-11-18');
        $this->assertTrue($abierto['fuente_disponible']);
        $this->assertFalse($abierto['fuente_completa']);

        // Cronograma cerrado al corte + 0 matriculados + reserva oficial para 1003 -> consulta vacía completa con causas
        DB::table('gestion_matriculas.cronograma_matricula')->where('id_cronograma', $cronograma)
            ->update(['fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01']);
        DB::table('gestion_matriculas.reserva_matricula')->insert([
            'id_estudiante' => 1003, 'id_periodo' => 202602, 'motivo' => 'Reserva por salud', 'resolucion' => 'RES-2026-044',
            'registrada_en' => '2026-08-20 10:00:00-05',
        ]);

        $completoVacio = $puente->padronCorteContinuidad(20, 202602, '2026-11-18');
        $this->assertTrue($completoVacio['fuente_disponible']);
        $this->assertTrue($completoVacio['fuente_completa']);
        $this->assertTrue($completoVacio['fuente_causas_completa']);
        $this->assertSame([], $completoVacio['matriculados']);
        $this->assertArrayHasKey(1003, $completoVacio['causas_oficiales']);
        $this->assertSame('RES-2026-044', $completoVacio['causas_oficiales'][1003]['referencia']);
        $this->assertSame(2, $completoVacio['cobertura']['estudiantes_activos']);
        $this->assertSame(1, $completoVacio['cobertura']['con_causa_oficial']);
        $this->assertSame(1, $completoVacio['cobertura']['sin_matricula_ni_causa']);
    }

    private function subirYConfirmar(string $tipo, string $csv, string $decision = 'confirmar', ?string $motivo = null): void
    {
        $payload = [
            'ambito' => '20-202602', 'tipo' => $tipo, 'referencia' => 'Lote '.$tipo, 'fecha_corte' => '2026-11-18',
            'archivo' => UploadedFile::fake()->createWithContent($tipo.'.csv', $csv),
        ];
        if ($motivo !== null) {
            $payload['motivo_rectificacion'] = $motivo;
        }
        $this->post(route('seguimiento-estudiante.secretaria.lotes.guardar'), $payload)->assertRedirect();
        $lote = DB::table('seguimiento_estudiante.recepcion_lote')->where('tipo', $tipo)->value('id_lote');
        $ver = (int) DB::table('seguimiento_estudiante.recepcion_revision')->where('id_lote', $lote)->max('version');
        $this->post(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$lote, $ver]), ['decision' => $decision])
            ->assertRedirect()->assertSessionHasNoErrors();
    }
}
