<?php

namespace Tests\Feature\GestionHorarios;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class AmbitoConsultaAdministrativaTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretaria_del_portal_accede_sin_un_segundo_proveedor(): void
    {
        $this->comprobar('secretaria');
    }

    public function test_director_del_portal_accede_sin_un_segundo_proveedor(): void
    {
        $this->comprobar('director_escuela');
    }

    private function comprobar(string $rol): void
    {
        $this->withoutVite();
        Role::findOrCreate($rol, 'web');
        $u = User::factory()->create();
        $u->assignRole($rol);
        foreach (['', '/oferta-academica', '/secciones', '/asignacion-docente', '/disponibilidad-docente', '/ambientes', '/restricciones', '/preparacion-generacion', '/horarios'] as $ruta) {
            $this->actingAs($u)->get('/gestion-horarios/administracion'.$ruta)->assertOk()->assertDontSee('403');
        }
    }

    public function test_alumno_no_accede_a_operaciones_administrativas(): void
    {
        Role::findOrCreate('alumno', 'web');
        $u = User::factory()->create();
        $u->assignRole('alumno');
        $this->actingAs($u)->get('/gestion-horarios/administracion')->assertForbidden();
    }

    public function test_profesor_no_accede_a_operaciones_administrativas(): void
    {
        Role::findOrCreate('profesor', 'web');
        $u = User::factory()->create();
        $u->assignRole('profesor');
        $this->actingAs($u)->get('/gestion-horarios/administracion')->assertForbidden();
    }

    public function test_invitado_debe_iniciar_sesion_en_el_portal(): void
    {
        $this->get('/gestion-horarios/administracion')->assertRedirect('/login');
    }
}
