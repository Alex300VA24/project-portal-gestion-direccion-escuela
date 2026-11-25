<?php

namespace Tests\Feature\GestionMatriculas;

use App\Models\User;
use App\Modules\GestionMatriculas\Services\AlertasSeguimiento;
use App\Modules\GestionMatriculas\Services\CasosNoRegulares;
use App\Modules\GestionMatriculas\Services\RegistrosAcademicos;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

/**
 * Matricular no Regular de punta a punta: casos que salen de la matrícula, bitácora, alertas, reportes
 * y registro de notas por sección, con el acceso de cada rol.
 */
final class SeguimientoNoRegularTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director;

    private User $secretaria;

    private User $profesor;

    private User $alumno;

    private int $usuarioDirector = 801;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requiere PostgreSQL para probar esquemas y restricciones.');
        }

        $this->createPrematriculaAcademicData();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->escenario();

        $this->director = $this->cuenta('revisor@example.test', 'director_escuela');
        $this->secretaria = $this->cuenta('secretaria@example.test', 'secretaria');
        $this->profesor = $this->cuenta('docente@example.test', 'profesor');
        $this->alumno = $this->cuenta('e2026001@unitru.edu.pe', 'alumno');
    }

    public function test_la_portada_es_publica_y_los_paneles_piden_sesion(): void
    {
        $this->get('/gestion-matriculas')->assertOk()->assertSee('Matricular no Regular')->assertSee('gestion_matriculas');
        $this->get(route('gestion-matriculas.entrada'))->assertRedirect(route('login'));
        $this->get(route('gestion-matriculas.coordinacion.casos'))->assertRedirect(route('login'));
        $this->get(route('gestion-matriculas.alumno.notas'))->assertRedirect(route('login'));
    }

    public function test_cada_rol_entra_a_su_panel_y_no_a_los_ajenos(): void
    {
        $this->actingAs($this->director)->get(route('gestion-matriculas.entrada'))->assertRedirect(route('gestion-matriculas.coordinacion.index'));
        $this->actingAs($this->secretaria)->get(route('gestion-matriculas.entrada'))->assertRedirect(route('gestion-matriculas.coordinacion.index'));
        $this->actingAs($this->profesor)->get(route('gestion-matriculas.entrada'))->assertRedirect(route('gestion-matriculas.profesor.secciones'));
        $this->actingAs($this->alumno)->get(route('gestion-matriculas.entrada'))->assertRedirect(route('gestion-matriculas.alumno.notas'));

        $this->actingAs($this->alumno)->get(route('gestion-matriculas.coordinacion.casos'))->assertForbidden();
        $this->actingAs($this->profesor)->get(route('gestion-matriculas.coordinacion.reportes'))->assertForbidden();
        $this->actingAs($this->secretaria)->get(route('gestion-matriculas.coordinacion.notas'))->assertForbidden();
        $this->actingAs($this->director)->get(route('gestion-matriculas.profesor.secciones'))->assertForbidden();
        $this->actingAs($this->profesor)->get(route('gestion-matriculas.alumno.notas'))->assertForbidden();
    }

    public function test_los_casos_salen_de_la_matricula_y_no_se_duplican(): void
    {
        $casos = app(CasosNoRegulares::class);

        $this->assertSame(1, $casos->detectarDesdeMatricula(202602, $this->usuarioDirector));
        $this->assertSame(0, $casos->detectarDesdeMatricula(202602, $this->usuarioDirector));

        $caso = $casos->listar(['periodo' => 202602])->first();
        $this->assertSame('2026001', $caso->codigo);
        $this->assertSame(2, (int) $caso->veces);
        $this->assertSame('En seguimiento', $caso->estado);
        $this->assertSame('matricula', $caso->origen);
        $this->assertSame(0, (int) $caso->entradas, 'La entrada automática no cuenta como seguimiento.');

        $this->actingAs($this->secretaria)->post(route('gestion-matriculas.coordinacion.casos.detectar'))->assertRedirect();
    }

    public function test_se_registra_a_mano_un_alumno_y_se_rechaza_el_duplicado(): void
    {
        $this->actingAs($this->secretaria)
            ->post(route('gestion-matriculas.coordinacion.casos.store'), ['codigo' => 'ABC123', 'id_curso_plan' => 502, 'veces' => 3, 'motivo' => 'Salud'])
            ->assertSessionHasErrors('codigo');

        $this->actingAs($this->secretaria)
            ->post(route('gestion-matriculas.coordinacion.casos.store'), ['codigo' => '99999999', 'id_curso_plan' => 502, 'veces' => 3, 'motivo' => 'Salud'])
            ->assertSessionHasErrors('codigo');

        $this->actingAs($this->secretaria)
            ->post(route('gestion-matriculas.coordinacion.casos.store'), ['codigo' => '2026001', 'id_curso_plan' => 502, 'veces' => 3, 'motivo' => 'Salud'])
            ->assertRedirect(route('gestion-matriculas.coordinacion.bitacora', '2026001'));

        $caso = DB::table('gestion_matriculas.caso_no_regular')->first();
        $this->assertSame('Riesgo alto', $caso->estado, 'Una tercera matrícula entra en riesgo alto.');
        $this->assertSame('manual', $caso->origen);

        $this->actingAs($this->secretaria)
            ->post(route('gestion-matriculas.coordinacion.casos.store'), ['codigo' => '2026001', 'id_curso_plan' => 502, 'veces' => 2, 'motivo' => 'Salud'])
            ->assertSessionHasErrors('codigo');
    }

    public function test_la_bitacora_registra_cambia_el_estado_y_elimina(): void
    {
        $caso = $this->casoDetectado();
        DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $caso)->update(['estado' => 'Sin contacto']);

        $this->actingAs($this->secretaria)->get(route('gestion-matriculas.coordinacion.bitacora', '99999999'))->assertNotFound();

        $url = route('gestion-matriculas.coordinacion.bitacora.store', '2026001');
        $datos = ['id_caso' => $caso, 'categoria' => 'Académico', 'motivo' => 'Bajo rendimiento', 'titulo' => 'Primera reunión', 'observacion' => 'Se conversó sobre sus notas.'];

        $this->actingAs($this->secretaria)->post($url, [...$datos, 'observacion' => 'hola'])->assertSessionHasErrors('observacion');
        $this->actingAs($this->secretaria)->post($url, [...$datos, 'fecha_seguimiento' => now()->subDay()->toDateString()])->assertSessionHasErrors('fecha_seguimiento');
        $this->actingAs($this->secretaria)->post($url, $datos)->assertRedirect();

        $fila = DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $caso)->first();
        $this->assertSame('En seguimiento', $fila->estado, 'Un caso sin contacto pasa a seguimiento al registrar gestión.');
        $this->assertSame('Bajo rendimiento', $fila->motivo);
        $this->actingAs($this->secretaria)->get(route('gestion-matriculas.coordinacion.bitacora', '2026001'))->assertOk()->assertSee('Primera reunión');

        $entrada = DB::table('gestion_matriculas.bitacora_caso')->where('titulo', 'Primera reunión')->value('id_entrada');
        $this->actingAs($this->secretaria)->delete(route('gestion-matriculas.coordinacion.bitacora.destroy', $entrada))->assertRedirect();
        $this->assertDatabaseMissing('gestion_matriculas.bitacora_caso', ['id_entrada' => $entrada]);
    }

    public function test_las_alertas_se_calculan_y_se_pueden_descartar(): void
    {
        $caso = $this->casoDetectado();
        $alertas = app(AlertasSeguimiento::class);

        $claves = array_column($alertas->pendientes(202602), 'clave');
        $this->assertContains("sin-seg-{$caso}", $claves);

        DB::table('gestion_matriculas.bitacora_caso')->insert([
            'id_caso' => $caso, 'categoria' => 'Personal', 'motivo' => 'Salud', 'titulo' => 'Revisar', 'observacion' => 'Volver a ver al estudiante.',
            'fecha_seguimiento' => now()->subDays(2)->toDateString(), 'automatica' => false,
        ]);
        $pendientes = collect($alertas->pendientes(202602));
        $this->assertNotContains("sin-seg-{$caso}", $pendientes->pluck('clave')->all());
        $this->assertSame('Revisión vencida', $pendientes->firstWhere('prioridad', 'alta')['titulo']);

        $clave = $pendientes->first()['clave'];
        $this->actingAs($this->secretaria)->post(route('gestion-matriculas.coordinacion.alertas.descartar', $clave))->assertRedirect();
        $this->assertNotContains($clave, array_column($alertas->pendientes(202602), 'clave'));
        $this->actingAs($this->secretaria)->post(route('gestion-matriculas.coordinacion.alertas.descartar', 'cualquier-cosa'))->assertNotFound();
    }

    public function test_el_estado_del_caso_se_actualiza_y_el_caso_se_elimina(): void
    {
        $caso = $this->casoDetectado();

        $this->actingAs($this->director)->patch(route('gestion-matriculas.coordinacion.casos.update', $caso), ['estado' => 'Regularizado'])->assertRedirect();
        $this->assertSame('Regularizado', DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $caso)->value('estado'));
        $this->actingAs($this->director)->patch(route('gestion-matriculas.coordinacion.casos.update', $caso), ['estado' => 'Inventado'])->assertSessionHasErrors('estado');

        $this->actingAs($this->director)->get(route('gestion-matriculas.coordinacion.casos', ['periodo' => 202602, 'estado' => 'Regularizado']))->assertOk()->assertSee('Programación Avanzada');
        $this->actingAs($this->director)->delete(route('gestion-matriculas.coordinacion.casos.destroy', $caso))->assertRedirect(route('gestion-matriculas.coordinacion.casos'));
        $this->assertDatabaseMissing('gestion_matriculas.caso_no_regular', ['id_caso' => $caso]);
        $this->assertDatabaseCount('gestion_matriculas.bitacora_caso', 0);
    }

    public function test_el_reporte_se_exporta_en_pdf_y_excel(): void
    {
        $this->casoDetectado();

        $this->actingAs($this->director)->get(route('gestion-matriculas.coordinacion.reportes', ['periodo' => 202602]))->assertOk()->assertSee('Casos por curso');

        $pdf = $this->actingAs($this->director)->get(route('gestion-matriculas.coordinacion.reportes.exportar', ['formato' => 'pdf', 'periodo' => 202602]));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($this->director)->get(route('gestion-matriculas.coordinacion.reportes.exportar', ['formato' => 'excel', 'periodo' => 202602]));
        $excel->assertOk();
        $this->assertStringStartsWith('PK', $excel->getContent(), 'Un .xlsx es un archivo zip.');
    }

    public function test_el_docente_califica_su_seccion_y_cierra_el_acta(): void
    {
        $seccion = 901;
        $this->actingAs($this->profesor)->get(route('gestion-matriculas.profesor.secciones'))->assertOk()->assertSee('Fundamentos de Programación');
        $this->actingAs($this->profesor)->get(route('gestion-matriculas.profesor.seccion', $seccion))->assertOk()->assertSee('Crear componentes');

        $this->actingAs($this->profesor)->post(route('gestion-matriculas.profesor.componentes', $seccion))->assertRedirect();
        $componentes = DB::table('gestion_matriculas.componente_evaluacion')->where('id_seccion', $seccion)->orderBy('orden')->pluck('id_componente', 'orden');
        $this->assertCount(3, $componentes);
        $this->actingAs($this->profesor)->post(route('gestion-matriculas.profesor.componentes', $seccion))->assertSessionHas('error');

        $detalle = (int) DB::table('gestion_matriculas.matricula_detalle')->where('id_seccion', $seccion)->value('id_detalle');
        $url = route('gestion-matriculas.profesor.guardar', $seccion);

        $this->actingAs($this->profesor)->put($url, ['notas' => [$detalle => [$componentes[1] => 25]]])->assertSessionHasErrors('notas.'.$detalle.'.'.$componentes[1]);

        $this->actingAs($this->profesor)->put($url, ['notas' => [$detalle => [$componentes[1] => 10, $componentes[2] => 14]]])->assertRedirect();
        $this->assertNull(DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $detalle)->value('nota_final'), 'Sin todos los componentes no hay nota final.');
        $this->actingAs($this->profesor)->post(route('gestion-matriculas.profesor.cerrar', $seccion))->assertSessionHas('error');

        $this->actingAs($this->profesor)->put($url, ['notas' => [$detalle => [$componentes[3] => 16]]])->assertRedirect();
        $this->assertEquals(13.6, (float) DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $detalle)->value('nota_final'), '10×30% + 14×30% + 16×40%');

        $this->actingAs($this->profesor)->post(route('gestion-matriculas.profesor.cerrar', $seccion))->assertSessionHas('status');
        $this->assertSame('Cerrada', DB::table('gestion_matriculas.acta_notas')->where('id_seccion', $seccion)->value('estado'));

        $this->actingAs($this->profesor)->put($url, ['notas' => [$detalle => [$componentes[1] => 20]]])->assertSessionHas('error');
        $this->assertEquals(10.0, (float) DB::table('gestion_matriculas.nota')->where('id_detalle', $detalle)->where('id_componente', $componentes[1])->value('valor'));

        $this->actingAs($this->secretaria)->post(route('gestion-matriculas.coordinacion.notas.reabrir', $seccion))->assertForbidden();
        $this->actingAs($this->director)->post(route('gestion-matriculas.coordinacion.notas.reabrir', $seccion))->assertRedirect();
        $this->assertSame('Abierta', DB::table('gestion_matriculas.acta_notas')->where('id_seccion', $seccion)->value('estado'));
    }

    public function test_un_docente_no_ve_las_secciones_de_otro(): void
    {
        DB::table('core.seccion')->where('id_seccion', 901)->update(['id_docente_responsable' => null]);

        $this->actingAs($this->profesor)->get(route('gestion-matriculas.profesor.seccion', 901))->assertNotFound();
        $this->actingAs($this->profesor)->put(route('gestion-matriculas.profesor.guardar', 901), ['notas' => [1 => [1 => 10]]])->assertNotFound();
        $this->actingAs($this->profesor)->post(route('gestion-matriculas.profesor.cerrar', 901))->assertNotFound();
    }

    public function test_el_alumno_ve_sus_notas_y_la_direccion_las_consulta(): void
    {
        $this->casoDetectado();

        $this->actingAs($this->alumno)->get(route('gestion-matriculas.alumno.notas'))
            ->assertOk()->assertSee('Programación Avanzada')->assertSee('2026-II')->assertSee('2026-I')->assertSee('Desaprobado');

        $this->actingAs($this->director)->get(route('gestion-matriculas.coordinacion.notas', ['periodo' => 0]))
            ->assertOk()->assertSee('Fundamentos de Programación')->assertSee('5.00');
        $this->actingAs($this->director)->get(route('gestion-matriculas.coordinacion.notas', ['periodo' => 0, 'condicion' => 'Aprobado']))->assertOk()->assertDontSee('5.00');
    }

    public function test_bienestar_recibe_la_matricula_real(): void
    {
        $registros = app(RegistrosAcademicos::class)->delPeriodo('2026-II');

        $this->assertCount(2, $registros);
        $repite = collect($registros)->firstWhere('curso', 'Fundamentos de Programación');
        $this->assertSame(2, $repite['veces'], 'Desaprobó el curso en 2026-I.');
        $this->assertSame(1, collect($registros)->firstWhere('curso', 'Programación Avanzada')['veces']);
        $this->assertSame(0.0, $repite['inasistencia']);
        $this->assertSame(7, $repite['creditos_periodo']);
        $this->assertSame(7, $repite['creditos_pendientes'], 'Ningún curso del plan está aprobado todavía.');
        $this->assertSame(5.0, $repite['promedio']);

        $docente = app(RegistrosAcademicos::class)->delDocente('DOC-PRUEBA', '2026-II');
        $this->assertSame(['2026001'], array_unique(array_column($docente, 'codigo')));
        $this->assertSame([], app(RegistrosAcademicos::class)->delPeriodo('1999-I'));
    }

    /** 2026-I (cerrado) con el curso desaprobado y 2026-II (activo) con el mismo curso otra vez. */
    private function escenario(): void
    {
        DB::table('core.estudiante')->where('id_estudiante', 1001)->update(['codigo_universitario' => '2026001']);
        foreach ([[1003, '70000003', 'Docente'], [1004, '70000004', 'Secretaria']] as [$persona, $documento, $nombres]) {
            DB::table('core.persona')->insert([
                'id_persona' => $persona, 'tipo_documento' => 'DNI', 'numero_documento' => $documento, 'nombres' => $nombres,
                'apellido_paterno' => 'Prueba', 'id_pais_nacionalidad' => 1, 'id_distrito_domicilio' => 1,
            ]);
        }
        DB::table('core.periodo_academico')->insert([
            'id_periodo' => 202601, 'codigo' => '2026-I', 'anio' => 2026, 'tipo' => 'I', 'fecha_inicio' => '2026-03-01',
            'fecha_fin' => '2026-07-20', 'numero_semanas' => 17, 'estado' => 'Cerrado',
        ]);
        DB::table('core.docente')->insert(['id_docente' => 700, 'id_persona' => 1003, 'codigo_docente' => 'DOC-PRUEBA', 'id_departamento' => 30, 'estado' => 'Activo']);
        DB::table('core.seccion')->insert(['id_seccion' => 902, 'id_periodo' => 202601, 'id_curso_plan' => 501, 'codigo' => 'A', 'capacidad' => 30, 'estado' => 'Activa']);
        DB::table('core.seccion')->where('id_seccion', 901)->update(['id_docente_responsable' => 700]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 802, 'id_persona' => 1001, 'correo_institucional' => 'e2026001@unitru.edu.pe', 'contrasena_hash' => 'x', 'debe_cambiar_contrasena' => false, 'estado' => 'Activo'],
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'docente@example.test', 'contrasena_hash' => 'x', 'debe_cambiar_contrasena' => false, 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'secretaria@example.test', 'contrasena_hash' => 'x', 'debe_cambiar_contrasena' => false, 'estado' => 'Activo'],
        ]);

        foreach ([[202601, 'Anterior', '2026-03-10', '2026-03-20'], [202602, 'Actual', '2026-08-01', '2026-08-10']] as [$periodo, , $inicio, $fin]) {
            DB::table('gestion_matriculas.cronograma_matricula')->insert(['id_cronograma' => $periodo, 'id_periodo' => $periodo, 'tipo' => 'Ordinaria', 'fecha_inicio' => $inicio, 'fecha_fin' => $fin]);
            DB::table('gestion_matriculas.matricula')->insert(['id_matricula' => $periodo, 'id_estudiante' => 1001, 'id_periodo' => $periodo, 'id_cronograma' => $periodo, 'estado' => 'Matriculada', 'registrado_por' => 801]);
        }
        // 2026-I: Fundamentos de Programación desaprobado (5). 2026-II: lo repite y suma Programación Avanzada.
        DB::table('gestion_matriculas.matricula_detalle')->insert([
            ['id_detalle' => 1, 'id_matricula' => 202601, 'id_seccion' => 902, 'estado' => 'Matriculado', 'nota_final' => 5],
            ['id_detalle' => 2, 'id_matricula' => 202602, 'id_seccion' => 901, 'estado' => 'Matriculado', 'nota_final' => null],
        ]);
        DB::table('core.seccion')->insert(['id_seccion' => 903, 'id_periodo' => 202602, 'id_curso_plan' => 502, 'codigo' => 'A', 'capacidad' => 30, 'estado' => 'Activa', 'id_docente_responsable' => 700]);
        DB::table('gestion_matriculas.matricula_detalle')->insert(['id_detalle' => 3, 'id_matricula' => 202602, 'id_seccion' => 903, 'estado' => 'Matriculado', 'nota_final' => null]);
    }

    private function casoDetectado(): int
    {
        app(CasosNoRegulares::class)->detectarDesdeMatricula(202602, $this->usuarioDirector);

        return (int) DB::table('gestion_matriculas.caso_no_regular')->value('id_caso');
    }

    private function cuenta(string $correo, string $rol): User
    {
        $user = User::factory()->create(['email' => $correo, 'email_verified_at' => now()]);
        $user->assignRole(Role::findOrCreate($rol, 'web'));

        return $user;
    }
}
