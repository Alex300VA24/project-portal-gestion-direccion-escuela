<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\RecalculoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class LotesSecretariaTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requiere PostgreSQL con las migraciones modulares.');
        }
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-19 12:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
    }

    public function test_scoped_reception_versions_changed_references_and_can_confirm_only_the_latest_valid_revision(): void
    {
        $cuenta = $this->cuenta(1002);
        $guardar = route('seguimiento-estudiante.secretaria.lotes.guardar');
        $form = fn () => $this->formulario('matriculas', "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,B,1");
        $this->actingAs($cuenta)->postJson($guardar, $form())->assertNotFound();
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            'id_persona' => 1002, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        $this->get(route('seguimiento-estudiante.secretaria.lotes.index'))
            ->assertOk()->assertSee('Ingeniería Informática');
        $this->postJson($guardar, array_replace($form(), ['ambito' => '21-202602']))->assertNotFound();
        $this->post($guardar, $form())->assertRedirect();
        $lote = DB::table('seguimiento_estudiante.recepcion_lote')->value('id_lote');
        $mostrar = fn (int $revision) => route('seguimiento-estudiante.secretaria.lotes.mostrar', [$lote, $revision]);
        $confirmar = fn (int $revision) => route('seguimiento-estudiante.secretaria.lotes.confirmar', [$lote, $revision]);

        $this->get($mostrar(1))->assertOk()->assertSee('0 de 1 filas con referencias verificadas.')
            ->assertDontSee('Confirmar validación')->assertDontSee('E2026001');
        $this->postJson($confirmar(1))->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->post($guardar, $form())->assertRedirect($mostrar(1));
        $this->assertDatabaseCount('seguimiento_estudiante.recepcion_revision', 1);

        DB::table('core.seccion')->where('id_seccion', 901)->update(['codigo' => 'B']);
        $this->post($guardar, $form())->assertRedirect($mostrar(2));
        $this->get($mostrar(2))->assertOk()->assertSee('1 de 1 filas con referencias verificadas.')->assertSee('Confirmar validación');
        $this->postJson($confirmar(1))->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->post($confirmar(2))->assertRedirect($mostrar(2));
        $this->post($confirmar(2))->assertRedirect($mostrar(2));
        $this->get($mostrar(2))->assertOk()->assertSee('Consolidado de matrículas aplicado al corte.');
        $this->assertDatabaseHas('seguimiento_estudiante.recepcion_revision', [
            'id_lote' => $lote, 'version' => 2, 'confirmado_por' => $cuenta->getKey(),
        ]);
        $this->assertDatabaseHas('seguimiento_estudiante.v_matricula_corte', [
            'id_lote' => $lote, 'version' => 2, 'id_estudiante' => 1001, 'id_seccion' => 901, 'veces' => 1,
        ]);
        $this->assertDatabaseHas(ColaRecepcion::TRABAJOS, [
            'id_lote' => $lote, 'version' => 2, 'estado' => 'Completado',
        ]);
        $this->assertDatabaseCount('gestion_matriculas.matricula', 0);
        $this->assertDatabaseCount('seguimiento_estudiante.recepcion_revision', 2);

        $original = route('seguimiento-estudiante.secretaria.lotes.original', [$lote, 1]);
        $this->assertSame($form()['archivo']->get(), $this->get($original)->assertOk()->streamedContent());
        DB::table('seguimiento_estudiante.recepcion_revision')->where('id_lote', $lote)->where('version', 2)->update(['original_base64' => null]);
        $this->get(route('seguimiento-estudiante.secretaria.lotes.original', [$lote, 2]))->assertNotFound();
        $this->post($guardar, $form())->assertRedirect($mostrar(2));
        $this->get($mostrar(2))->assertSee('Descargar CSV original');

        $this->actingAs($this->cuenta(1001))->get($mostrar(2))->assertNotFound();
        $this->get($original)->assertNotFound();
        $this->postJson($confirmar(2))->assertNotFound();
    }

    public function test_notes_and_attendance_resolve_official_enrollment_without_modifying_it(): void
    {
        $cuenta = $this->cuenta(1002);
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            'id_persona' => 1002, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        $cronograma = DB::table('gestion_matriculas.cronograma_matricula')->insertGetId([
            'id_periodo' => 202602, 'tipo' => 'Regular', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-09-01',
        ], 'id_cronograma');
        $matricula = DB::table('gestion_matriculas.matricula')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_cronograma' => $cronograma, 'estado' => 'Matriculada',
            'registrado_por' => 801,
        ], 'id_matricula');
        $detalle = DB::table('gestion_matriculas.matricula_detalle')->insertGetId([
            'id_matricula' => $matricula, 'id_seccion' => 901, 'estado' => 'Matriculado',
        ], 'id_detalle');
        $componente = DB::table('gestion_matriculas.componente_evaluacion')->insertGetId([
            'id_seccion' => 901, 'nombre' => 'Parcial 1', 'orden' => 1, 'peso' => 100,
        ], 'id_componente');
        $this->actingAs($cuenta);
        $guardar = route('seguimiento-estudiante.secretaria.lotes.guardar');
        $notas = <<<CSV
            registration,student,course,section,unit,value
            DETALLE:$detalle,,,,Parcial 1,18
            ,E2026001,CP-501,A,Parcial 1,16
            DETALLE:$detalle,E2026002,,,Parcial 1,17
            DETALLE:$detalle,,,,NPR,12
            CSV;
        $this->post($guardar, $this->formulario('notas', $notas))->assertRedirect();
        $this->post($guardar, $this->formulario('asistencia', "student,course,section,total,absent\nE2026001,CP-501,A,20,3"))->assertRedirect();

        $revision = fn (string $tipo) => json_decode(DB::table('seguimiento_estudiante.recepcion_revision as revision')
            ->join('seguimiento_estudiante.recepcion_lote as lote', 'lote.id_lote', '=', 'revision.id_lote')
            ->where('lote.tipo', $tipo)->value('revision.resultado'), true);
        $resultado = $revision('notas');
        $this->assertSame([2], array_keys($resultado['registros']));
        $this->assertSame([3, 4, 5], array_keys($resultado['errores']));
        $this->assertSame($componente, $resultado['registros'][2]['id_componente']);
        $this->assertStringNotContainsString('E2026002', json_encode($resultado));
        $this->assertSame('3', $revision('asistencia')['registros'][2]['absent']);
        $this->assertDatabaseCount('gestion_matriculas.nota', 0);
        $soloNota = fn () => $this->formulario('notas', "registration,unit,value\nDETALLE:$detalle,Parcial 1,14");
        $this->post($guardar, $soloNota())->assertRedirect();
        $loteNotas = DB::table('seguimiento_estudiante.recepcion_lote')->where('tipo', 'notas')->value('id_lote');
        $this->get(route('seguimiento-estudiante.secretaria.lotes.mostrar', [$loteNotas, 2]))->assertOk()->assertSee('Sin nota oficial');
        DB::table('gestion_matriculas.nota')->insert(['id_detalle' => $detalle, 'id_componente' => $componente, 'valor' => 16, 'registrado_por' => 801]);
        $this->postJson(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$loteNotas, 2]))
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->post($guardar, $soloNota())->assertRedirect();
        $this->get(route('seguimiento-estudiante.secretaria.lotes.mostrar', [$loteNotas, 3]))->assertOk()->assertSee('Diferencia');
        $confirmarNota = fn (int $v) => route('seguimiento-estudiante.secretaria.lotes.confirmar', [$loteNotas, $v]);
        $this->get(route('seguimiento-estudiante.secretaria.lotes.mostrar', [$loteNotas, 3]))
            ->assertSee('Continuar de todas formas')->assertSee('Cancelar carga');
        $this->postJson($confirmarNota(3))->assertUnprocessable();
        $this->post($confirmarNota(3), ['decision' => 'cancelar'])->assertRedirect();
        $this->postJson($confirmarNota(3), ['decision' => 'reemplazar'])->assertUnprocessable();
        $this->assertDatabaseCount('seguimiento_estudiante.auditoria_notas', 0);
        $this->assertDatabaseHas('gestion_matriculas.nota', ['id_detalle' => $detalle, 'id_componente' => $componente, 'valor' => 16]);
        $this->post($guardar, $soloNota())->assertRedirect();
        DB::table('gestion_matriculas.acta_notas')->insert(['id_seccion' => 901, 'estado' => 'Cerrada']);
        $this->postJson($confirmarNota(4), ['decision' => 'reemplazar'])->assertUnprocessable();
        $this->assertDatabaseCount('seguimiento_estudiante.auditoria_notas', 0);
        DB::table('gestion_matriculas.acta_notas')->where('id_seccion', 901)->update(['estado' => 'Abierta']);
        $this->post($confirmarNota(4), ['decision' => 'reemplazar'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($confirmarNota(4), ['decision' => 'reemplazar'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gestion_matriculas.nota', ['id_detalle' => $detalle, 'id_componente' => $componente, 'valor' => 14]);
        $this->assertDatabaseHas('gestion_matriculas.matricula_detalle', ['id_detalle' => $detalle, 'nota_final' => 14]);
        $audit = DB::table('seguimiento_estudiante.auditoria_notas')->sole();
        $this->assertSame((int) $cuenta->id, (int) $audit->id_cuenta);
        $this->assertSame(1002, (int) $audit->id_persona);
        $this->assertNotEmpty($audit->registrado_en);
        $cambio = json_decode($audit->cambios, true, flags: JSON_THROW_ON_ERROR)[0];
        $this->assertEquals(16, $cambio['anterior']);
        $this->assertEquals(14, $cambio['nueva']);
        $original = $this->get(route('seguimiento-estudiante.secretaria.lotes.original', [$loteNotas, 4]))->assertOk()->streamedContent();
        $this->assertSame($soloNota()['archivo']->get(), $original);
        $this->assertSame(hash('sha256', $original), $audit->sha256);
        $this->get(route('seguimiento-estudiante.secretaria.lotes.index'))->assertSee($cuenta->name)->assertSee('Descargar CSV de este cambio');
        $otra = $this->cuenta(1001);
        $this->actingAs($otra)->postJson($confirmarNota(4), ['decision' => 'reemplazar'])->assertNotFound();
        $this->get(route('seguimiento-estudiante.secretaria.lotes.index'))->assertDontSee('Descargar CSV de este cambio');
        $this->actingAs($cuenta);
        DB::table('gestion_matriculas.nota')->where('id_detalle', $detalle)->delete();
        $this->post($guardar, $soloNota() + ['motivo_rectificacion' => 'Completar nota faltante'])->assertRedirect();
        $this->post($confirmarNota(5))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gestion_matriculas.nota', ['id_detalle' => $detalle, 'valor' => 14]);
        $this->assertDatabaseCount('seguimiento_estudiante.auditoria_notas', 2);
        $this->assertDatabaseCount('gestion_matriculas.asistencia', 0);

        $loteAsistencia = DB::table('seguimiento_estudiante.recepcion_lote')->where('tipo', 'asistencia')->value('id_lote');
        $confirmar = fn ($version) => route('seguimiento-estudiante.secretaria.lotes.confirmar', [$loteAsistencia, $version]);
        $this->post($confirmar(1))->assertRedirect();
        $this->post($confirmar(1))->assertRedirect();
        $this->assertDatabaseCount('seguimiento_estudiante.asistencia_corte', 1);
        $corregir = fn () => $this->formulario('asistencia', "student,course,section,total,absent\nE2026001,CP-501,A,20,4");
        $this->postJson($guardar, $corregir())->assertUnprocessable()->assertJsonValidationErrors('motivo_rectificacion');
        $this->post($guardar, $corregir() + ['motivo_rectificacion' => 'Corrección de fuente'])->assertRedirect();
        $this->post($confirmar(2))->assertRedirect();
        $this->assertDatabaseCount('seguimiento_estudiante.asistencia_corte', 2);
        $this->assertDatabaseCount('seguimiento_estudiante.v_asistencia_corte', 1);
        $this->assertDatabaseHas('seguimiento_estudiante.v_asistencia_corte', ['faltas' => 4, 'total' => 20]);
        $this->assertDatabaseCount('gestion_matriculas.asistencia', 0);

        DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $detalle)
            ->update(['estado' => 'Retirado', 'retirado_en' => '2026-11-19T09:00:00-05:00']);
        $this->post($guardar, $this->formulario('asistencia', "student,course,section,total,absent\nE2026001,CP-501,A,20,3") + ['motivo_rectificacion' => 'Rectificación de prueba'])
            ->assertRedirect(route('seguimiento-estudiante.secretaria.lotes.mostrar', [$loteAsistencia, 3]));
        DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $detalle)
            ->update(['retirado_en' => '2026-11-18T09:00:00-05:00']);
        $this->postJson(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$loteAsistencia, 3]))
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $detalle)
            ->update(['retirado_en' => '2026-11-19T09:00:00-05:00']);
        DB::table('gestion_matriculas.matricula')->where('id_matricula', $matricula)->update(['estado' => 'Anulada']);
        $this->postJson(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$loteAsistencia, 3]))
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertDatabaseHas('seguimiento_estudiante.recepcion_revision', [
            'id_lote' => $loteAsistencia, 'version' => 3, 'confirmado_en' => null,
        ]);
    }

    public function test_queue_recovers_interrupted_batch_isolates_failing_students_and_allows_retry(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 90]);
        $cuenta = $this->cuenta(1002);
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            'id_persona' => 1002, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert(array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003']));
        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert(array_replace($estBase, [
            'id_estudiante' => 1003, 'id_persona' => 1003, 'codigo_universitario' => 'E2026003',
        ]));

        $this->actingAs($cuenta);
        $csv = "codigo_estudiante,curso,seccion,vez\nE2026001,CP-501,A,1\nE2026003,CP-501,A,3";
        $this->post(route('seguimiento-estudiante.secretaria.lotes.guardar'), $this->formulario('matriculas', $csv))
            ->assertRedirect();
        $lote = DB::table('seguimiento_estudiante.recepcion_lote')->value('id_lote');
        $this->post(route('seguimiento-estudiante.secretaria.lotes.confirmar', [$lote, 1]))
            ->assertRedirect(route('seguimiento-estudiante.secretaria.lotes.mostrar', [$lote, 1]));

        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas(ColaRecepcion::TRABAJOS, ['id_lote' => $lote, 'version' => 1, 'estado' => 'Pendiente']);
        $this->assertDatabaseCount(ColaRecepcion::ITEMS, 2);

        // Simular reserva vencida tras interrupción de un worker
        DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['attempts' => 1, 'reserved_at' => now()->timestamp - 95]);
        DB::table(ColaRecepcion::TRABAJOS)->where(['id_lote' => $lote, 'version' => 1])->update(['reservado_hasta' => now()->subMinutes(10)]);
        $this->artisan('seguimiento-estudiante:recuperar-recepciones')->assertExitCode(0);
        $this->assertDatabaseCount('jobs', 1);

        $conteo1001 = 0;
        $fallar1003 = true;
        $baseRecalculo = app(RecalculoEstudianteService::class);
        app()->instance(RecalculoEstudianteService::class, new class($baseRecalculo, $conteo1001, $fallar1003) extends RecalculoEstudianteService
        {
            public function __construct(
                private readonly RecalculoEstudianteService $base,
                private int &$conteo1001,
                private bool &$fallar1003,
            ) {}

            public function recalcular(int $escuela, int $periodo, int $estudiante, int $idLote, int $version): array
            {
                if ($estudiante === 1003 && $this->fallar1003) {
                    throw new \RuntimeException('Falla simulada de fuente para 1003');
                }
                if ($estudiante === 1001) {
                    $this->conteo1001++;
                }

                return $this->base->recalcular($escuela, $periodo, $estudiante, $idLote, $version);
            }
        });

        $worker = ['connection' => 'database', '--queue' => ColaRecepcion::COLA, '--once' => true];
        for ($i = 0; $i < 3; $i++) {
            DB::table('jobs')->where('queue', ColaRecepcion::COLA)->update(['available_at' => now()->timestamp - 1]);
            $this->artisan('queue:work', $worker)->assertExitCode(0);
        }

        $this->assertSame(1, $conteo1001);
        $this->assertDatabaseHas(ColaRecepcion::ITEMS, ['id_lote' => $lote, 'version' => 1, 'id_estudiante' => 1001, 'estado' => 'Procesado', 'intentos' => 1]);
        $this->assertDatabaseHas(ColaRecepcion::ITEMS, ['id_lote' => $lote, 'version' => 1, 'id_estudiante' => 1003, 'estado' => 'Error', 'intentos' => 3]);
        $this->assertDatabaseHas(ColaRecepcion::TRABAJOS, ['id_lote' => $lote, 'version' => 1, 'estado' => 'Con errores']);

        $mostrar = route('seguimiento-estudiante.secretaria.lotes.mostrar', [$lote, 1]);
        $this->get($mostrar)->assertOk()->assertSee('Con errores')->assertSee('E2026003')->assertSee('Falla simulada de fuente para 1003');

        $fallar1003 = false;
        $this->post(route('seguimiento-estudiante.secretaria.lotes.reintentar', [$lote, 1]))->assertRedirect($mostrar);
        $this->artisan('queue:work', $worker)->assertExitCode(0);

        $this->assertSame(1, $conteo1001);
        $this->assertDatabaseHas(ColaRecepcion::ITEMS, ['id_lote' => $lote, 'version' => 1, 'id_estudiante' => 1003, 'estado' => 'Procesado', 'intentos' => 1]);
        $this->assertDatabaseHas(ColaRecepcion::TRABAJOS, ['id_lote' => $lote, 'version' => 1, 'estado' => 'Completado']);
    }

    private function cuenta(int $persona): User
    {
        $cuenta = User::factory()->create();
        DB::table('seguimiento_estudiante.identidad_cuenta')->insert(['id_usuario' => $cuenta->getKey(), 'id_persona' => $persona]);
        foreach (['view', 'secretaria.lotes'] as $permiso) {
            $cuenta->givePermissionTo(Permission::findOrCreate('seguimiento-estudiante.'.$permiso, 'web'));
        }

        return $cuenta;
    }

    private function formulario(string $tipo, string $contenido): array
    {
        return [
            'ambito' => '20-202602',
            'tipo' => $tipo,
            'referencia' => 'Corte académico de noviembre',
            'fecha_corte' => '2026-11-18',
            'archivo' => UploadedFile::fake()->createWithContent('corte.csv', $contenido),
        ];
    }
}
