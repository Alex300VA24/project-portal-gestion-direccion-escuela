<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\GestionAccesos;
use App\Services\Portal\PortalSummary;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class FaseCeroTest extends TestCase
{
    use CreatesPrematriculaAcademicData, DatabaseTransactions;

    private User $admin;

    private User $destino;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-19 12:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo(['seguimiento-estudiante.view', 'seguimiento-estudiante.accesos.gestionar']);
        DB::table('seguimiento_estudiante.identidad_cuenta')->insert(['id_usuario' => $this->admin->id, 'id_persona' => 1001]);
        $this->destino = User::factory()->create(['email' => 'revisor@example.test']);
    }

    private function cambio(string $tipo, string $accion, int $revision): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('seguimiento-estudiante.accesos.guardar'), [
            'tipo' => $tipo, 'accion' => $accion, 'cuenta' => $this->destino->id, 'motivo' => 'Resolución académica de prueba',
            'escuela' => 20, 'periodo' => 202602, 'revision' => $revision,
        ]);
    }

    public function test_directorio_exportacion_contadores_y_revocacion(): void
    {
        $this->destino->assignRole(['director_escuela', 'profesor']);
        $this->withSession(['portal.active_role' => 'director_escuela']);
        $directorio = route('seguimiento-estudiante.index');
        $perfil = route('seguimiento-estudiante.expediente', 1001);
        $this->actingAs($this->destino)->get($directorio)->assertForbidden();
        $this->cambio('identidad', 'alta', 0)->assertSessionHasNoErrors();
        $this->cambio('coordinacion', 'alta', 1)->assertSessionHasNoErrors();
        $this->cambio('coordinacion', 'baja', 1)->assertSessionHasErrors('revision');
        $this->actingAs($this->destino)->get($perfil)->assertOk()->assertDontSee('Mi situación académica');
        $this->get(route('seguimiento-estudiante.accesos.index'))->assertForbidden();

        DB::table('core.escuela_profesional')->insert(['id_escuela' => 21, 'id_facultad' => 10, 'codigo' => 'OTR', 'nombre' => 'Otra escuela', 'estado' => 'Activo']);
        DB::table('core.periodo_academico')->insert(['id_periodo' => 202601, 'codigo' => '2026-I', 'anio' => 2026,
            'tipo' => 'I', 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-07-01', 'numero_semanas' => 17, 'estado' => 'Cerrado']);
        $base = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        foreach ([[1003, 21, 202602], [1004, 20, 202601]] as [$id, $escuela, $periodo]) {
            $persona = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
            DB::table('core.persona')->insert(array_replace($persona, ['id_persona' => $id, 'numero_documento' => (string) (70000000 + $id)]));
            DB::table('core.estudiante')->insert(array_replace($base, ['id_estudiante' => $id, 'id_persona' => $id,
                'id_escuela' => $escuela, 'id_periodo_ingreso' => $periodo, 'codigo_universitario' => 'OTRO'.$id]));
            $this->get(route('seguimiento-estudiante.expediente', $id))->assertNotFound();
        }
        foreach ([[1001, 202602], [1001, 202601], [1003, 202602], [1004, 202601]] as [$alumno, $periodo]) {
            DB::table('seguimiento_estudiante.solicitud_estudiante')->insert(['id_estudiante' => $alumno,
                'id_periodo' => $periodo, 'asunto' => 'Consulta', 'descripcion' => 'Contenido reservado']);
        }
        $this->get($directorio)->assertOk()->assertViewHas('estudiantes', fn ($p) => $p->total() === 1);
        $this->get($perfil)->assertOk()->assertDontSee('Contenido reservado');
        $csv = $this->get(route('seguimiento-estudiante.directorio.exportar'))->assertOk()->streamedContent();
        $this->assertStringContainsString('E2026001', $csv);
        $this->assertStringNotContainsString('OTRO', $csv);
        $bandeja = fn () => app(PortalSummary::class)->agenda($this->destino, 'director_escuela',
            [['code' => 'SES', 'name' => 'Seguimiento', 'url' => $directorio, 'icon' => '']], null)['items'];
        $this->assertSame(1, $bandeja()[0]['value']);
        $this->withSession(['portal.active_role' => 'profesor'])->get($perfil)->assertNotFound();
        DB::table('core.docente')->insert(['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo']);
        $this->get($perfil)->assertOk();
        $itemsDocente = app(PortalSummary::class)->agenda($this->destino, 'profesor',
            [['code' => 'SES', 'name' => 'Seguimiento', 'url' => $directorio, 'icon' => '']], null)['items'];
        $this->assertSame(1, $itemsDocente[0]['value']);
        $this->withSession(['portal.active_role' => 'director_escuela'])->get($perfil)->assertOk();
        $this->cambio('coordinacion', 'baja', 2)->assertSessionHasNoErrors();
        $this->actingAs($this->destino)->get($perfil)->assertNotFound();
        $this->assertSame([], $bandeja());
        $this->cambio('identidad', 'baja', 3)->assertSessionHasNoErrors();
        $this->actingAs($this->destino)->get($directorio)->assertForbidden();
        $this->assertDatabaseHas(GestionAccesos::HISTORIAL, ['revision' => 4, 'actor' => $this->admin->id,
            'cuenta' => $this->destino->id, 'persona_anterior' => 1002, 'persona' => null]);
    }

    public function test_actualizacion_de_identidad_usa_la_fuente_institucional_y_conserva_la_revision(): void
    {
        $this->destino->assignRole('alumno');
        $this->cambio('identidad', 'alta', 0)->assertSessionHasNoErrors();
        $persona = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert(array_replace($persona, ['id_persona' => 1003, 'numero_documento' => '70001003']));
        DB::table('seguridad.usuario')->where('id_usuario', 801)->update(['id_persona' => 1003]);
        $this->actingAs($this->destino)->get(route('seguimiento-estudiante.index'))->assertForbidden();
        $this->cambio('identidad', 'alta', 1)->assertSessionHasNoErrors();
        $this->assertDatabaseHas(GestionAccesos::HISTORIAL, ['revision' => 2, 'persona_anterior' => 1002, 'persona' => 1003]);
        $this->get(route('seguimiento-estudiante.accesos.index', ['cuenta' => $this->destino->id]))
            ->assertOk()->assertViewHas('persona', 1003);
        DB::table('seguridad.usuario')->where('id_usuario', 801)->update(['id_persona' => 1001]);
        $this->cambio('identidad', 'alta', 2)->assertSessionHasErrors('cuenta');
        $this->assertDatabaseHas('seguimiento_estudiante.identidad_cuenta', ['id_usuario' => $this->destino->id, 'id_persona' => 1003]);
    }

    public function test_habilitaciones_de_secretaria_y_tutoria_se_reevaluan(): void
    {
        $this->destino->assignRole(['secretaria', 'profesor']);
        $this->cambio('identidad', 'alta', 0)->assertSessionHasNoErrors();
        $this->cambio('secretaria', 'alta', 1)->assertSessionHasNoErrors();
        $this->actingAs($this->destino)->withSession(['portal.active_role' => 'secretaria'])
            ->get(route('seguimiento-estudiante.secretaria.lotes.index'))->assertOk()->assertViewHas('ambitos', fn ($ambitos) => $ambitos->count() === 1);
        $this->cambio('secretaria', 'baja', 2)->assertSessionHasNoErrors();
        $this->actingAs($this->destino)->get(route('seguimiento-estudiante.secretaria.lotes.index'))->assertOk()->assertViewHas('ambitos', fn ($ambitos) => $ambitos->isEmpty());
        DB::table('core.docente')->insert(['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo']);
        $this->cambio('tutoria', 'alta', 3)->assertSessionHasNoErrors();
        $asignacion = DB::table('seguimiento_estudiante.tutor_asignacion');
        $asignacion->insert(['id_docente' => 101, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01']);
        $perfil = route('seguimiento-estudiante.expediente', 1001);
        $this->actingAs($this->destino)->withSession(['portal.active_role' => 'profesor'])->get($perfil)->assertOk();
        $this->cambio('tutoria', 'baja', 4)->assertSessionHasErrors('cuenta');
        $this->cambio('coordinacion', 'alta', 4)->assertSessionHasErrors('cuenta');
        $asignacion->where('id_docente', 101)->update(['estado' => 'Finalizada']);
        $this->cambio('tutoria', 'baja', 4)->assertSessionHasNoErrors();
        $this->actingAs($this->destino)->get($perfil)->assertNotFound();
        DB::table('seguridad.usuario')->where('id_persona', 1002)->update(['estado' => 'Inactivo']);
        $this->get(route('seguimiento-estudiante.index'))->assertForbidden();
    }

    public function test_la_carga_teorica_y_la_habilitacion_docente_se_resuelven_independientemente(): void
    {
        $this->destino->assignRole('profesor');
        $this->cambio('identidad', 'alta', 0)->assertSessionHasNoErrors();
        DB::table('core.docente')->insert(['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30,
            'codigo_docente' => 'D101', 'estado' => 'Activo']);
        $actividades = DB::table('gestion_horarios.actividad_academica');
        $id = $actividades->insertGetId(['id_seccion' => 901, 'tipo_actividad' => 'PRACTICA', 'dia_semana' => 'LUNES',
            'hora_inicio' => '08:00', 'hora_fin' => '09:00'], 'id_actividad');
        DB::table('gestion_horarios.asignacion_docente')->insert(['id_actividad' => $id, 'id_docente' => 101, 'estado' => 'CONFIRMADA']);
        $url = route('seguimiento-estudiante.index');
        $this->actingAs($this->destino)->get($url)->assertOk()->assertDontSee('Sección de consejería')->assertDontSee('Habilitación de tutoría');
        $actividades->where('id_actividad', $id)->update(['tipo_actividad' => 'TEORIA']);
        $this->get($url)->assertOk()->assertSee('Sección de consejería')->assertDontSee('Habilitación de tutoría');
        $this->cambio('tutoria', 'alta', 1)->assertSessionHasNoErrors();
        $this->actingAs($this->destino)->get($url)->assertOk()->assertSee('Sección de consejería')->assertSee('Habilitación de tutoría');
        $actividades->where('id_actividad', $id)->update(['tipo_actividad' => 'PRACTICA']);
        $this->get($url)->assertOk()->assertDontSee('Sección de consejería')->assertSee('Habilitación de tutoría');
    }

    public function test_alumno_consulta_su_resumen_sin_observaciones_ni_criterios_internos(): void
    {
        $this->admin->assignRole('alumno');
        DB::table('seguimiento_estudiante.situacion_academica')->insert(['id_estudiante' => 1001, 'id_periodo' => 202602, 'condicion' => 'Condición personal verificada']);
        $this->actingAs($this->admin)->get(route('seguimiento-estudiante.expediente', 1001))->assertOk()
            ->assertSee('Mi situación académica')->assertSee('Condición personal verificada')->assertSee('Alertas abiertas: 0')
            ->assertDontSee('Observaciones privadas')->assertDontSee('Valor detectado');
    }

    public function test_relevo_atomico_de_coordinacion_conserva_respaldo_y_exige_reasignar_tutorados(): void
    {
        $persona = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert(array_replace($persona, ['id_persona' => 1003, 'numero_documento' => '70001003']));
        DB::table('seguridad.usuario')->insert(['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'entrante@example.test', 'contrasena_hash' => 'hash-prueba', 'estado' => 'Activo']);
        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1003, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);
        $entrante = User::factory()->create(['email' => 'entrante@example.test']);
        $this->destino->assignRole(['director_escuela', 'profesor']);
        $entrante->assignRole(['director_escuela', 'profesor']);

        $this->cambio('identidad', 'alta', 0)->assertSessionHasNoErrors();
        $this->cambio('coordinacion', 'alta', 1)->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('seguimiento-estudiante.accesos.guardar'), [
            'tipo' => 'identidad', 'accion' => 'alta', 'cuenta' => $entrante->id,
            'motivo' => 'Alta institucional de relevo', 'revision' => 0,
        ])->assertSessionHasNoErrors();

        DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
            'id_docente' => 102, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01',
        ]);

        $relevo = fn (int $rev, ?string $respaldo) => $this->actingAs($this->admin)->post(route('seguimiento-estudiante.accesos.guardar'), array_filter([
            'tipo' => 'coordinacion', 'accion' => 'relevo', 'cuenta' => $entrante->id,
            'escuela' => 20, 'periodo' => 202602, 'revision' => $rev,
            'motivo' => 'Designación formal de relevo de coordinación', 'respaldo' => $respaldo,
        ], fn ($v) => $v !== null));

        $relevo(1, null)->assertSessionHasErrors('respaldo');
        $relevo(1, 'RD-015-2026')->assertSessionHasErrors('cuenta');

        DB::table('seguimiento_estudiante.tutor_asignacion')->where('id_docente', 102)->update(['estado' => 'Finalizada']);
        $relevo(1, 'RD-015-2026')->assertSessionHasNoErrors();
        $relevo(1, 'RD-015-2026')->assertSessionHasErrors('revision');

        $this->assertDatabaseHas('seguimiento_estudiante.coordinacion_ambito', ['id_escuela' => 20, 'id_periodo' => 202602, 'id_persona' => 1003]);
        $this->assertDatabaseMissing('seguimiento_estudiante.coordinacion_ambito', ['id_escuela' => 20, 'id_periodo' => 202602, 'id_persona' => 1002]);
        $this->assertDatabaseHas('core.docente', ['id_docente' => 101, 'estado' => 'Activo']);
        $this->assertDatabaseHas(GestionAccesos::HISTORIAL, ['cuenta' => $this->destino->id, 'operacion' => 'coordinacion.baja', 'respaldo' => 'RD-015-2026']);
        $this->assertDatabaseHas(GestionAccesos::HISTORIAL, ['cuenta' => $entrante->id, 'operacion' => 'coordinacion.relevo', 'persona_anterior' => 1002, 'persona' => 1003, 'respaldo' => 'RD-015-2026']);

        $perfil = route('seguimiento-estudiante.expediente', 1001);
        $this->actingAs($this->destino)->withSession(['portal.active_role' => 'director_escuela'])->get($perfil)->assertNotFound();
        $this->actingAs($entrante)->withSession(['portal.active_role' => 'director_escuela'])->get($perfil)->assertOk();
    }

    public function test_coordinacion_habilita_y_deshabilita_tutores_en_su_ambito_y_comando_asigna_titular(): void
    {
        $persona = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert(array_replace($persona, ['id_persona' => 1003, 'numero_documento' => '70001003']));
        DB::table('seguridad.usuario')->insert(['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'coordinador@example.test', 'contrasena_hash' => 'hash-prueba', 'estado' => 'Activo']);
        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1003, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);
        $coordinador = User::factory()->create(['email' => 'coordinador@example.test']);
        $coordinador->assignRole('director_escuela');
        $this->destino->assignRole('profesor');

        $this->artisan('seguimiento-estudiante:titular-accesos', ['email' => $coordinador->email])->assertExitCode(1);
        $this->actingAs($this->admin)->post(route('seguimiento-estudiante.accesos.guardar'), [
            'tipo' => 'identidad', 'accion' => 'alta', 'cuenta' => $coordinador->id,
            'motivo' => 'Alta institucional de coordinador', 'revision' => 0,
        ])->assertSessionHasNoErrors();
        $this->artisan('seguimiento-estudiante:titular-accesos', ['email' => $coordinador->email])->assertExitCode(0);
        $this->actingAs($coordinador)->get(route('seguimiento-estudiante.accesos.index'))->assertOk()->assertSee('Cuenta del portal');
        $this->artisan('seguimiento-estudiante:titular-accesos', ['email' => $coordinador->email, '--revocar' => true])->assertExitCode(0);
        $this->actingAs($coordinador->fresh())->get(route('seguimiento-estudiante.accesos.index'))->assertForbidden();

        $this->cambio('identidad', 'alta', 0)->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('seguimiento-estudiante.accesos.guardar'), [
            'tipo' => 'coordinacion', 'accion' => 'alta', 'cuenta' => $coordinador->id,
            'escuela' => 20, 'periodo' => 202602, 'revision' => 1, 'motivo' => 'Designación inicial de coordinación',
        ])->assertSessionHasNoErrors();

        $rutaTutores = route('seguimiento-estudiante.asignaciones.tutores.guardar', [20, 202602]);
        $this->actingAs($coordinador)->get(route('seguimiento-estudiante.asignaciones.tutores', [20, 202602]))
            ->assertOk()->assertSee('D101');
        $this->post($rutaTutores, [
            'id_docente' => 102, 'accion' => 'alta', 'motivo' => 'Intento de autohabilitación',
        ])->assertSessionHasErrors('id_docente');

        $this->post($rutaTutores, [
            'id_docente' => 101, 'accion' => 'alta', 'motivo' => 'Habilitación tutorial del semestre', 'respaldo' => 'Acta 04-2026',
        ])->assertRedirect(route('seguimiento-estudiante.asignaciones.tutores', [20, 202602]));
        $this->assertDatabaseHas('seguimiento_estudiante.tutor_habilitado', ['id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602]);

        DB::table('seguimiento_estudiante.tutor_asignacion')->insert([
            'id_docente' => 101, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01',
        ]);
        $perfil = route('seguimiento-estudiante.expediente', 1001);
        $this->actingAs($this->destino)->get($perfil)->assertOk();

        $this->actingAs($coordinador)->post($rutaTutores, [
            'id_docente' => 101, 'accion' => 'baja', 'motivo' => 'Cese sin reasignación previa',
        ])->assertSessionHasErrors('id_docente');

        DB::table('seguimiento_estudiante.tutor_asignacion')->where('id_docente', 101)->update(['estado' => 'Finalizada']);
        $this->post($rutaTutores, [
            'id_docente' => 101, 'accion' => 'baja', 'motivo' => 'Cese tras reasignación de tutorados',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('seguimiento_estudiante.tutor_habilitado', ['id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602]);
        $this->assertDatabaseHas(GestionAccesos::HISTORIAL, ['cuenta' => $this->destino->id, 'operacion' => 'tutoria.alta', 'respaldo' => 'Acta 04-2026']);
        $this->actingAs($this->destino)->get($perfil)->assertNotFound();
    }
}
