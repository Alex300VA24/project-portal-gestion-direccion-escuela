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
}
