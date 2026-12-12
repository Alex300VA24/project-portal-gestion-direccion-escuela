<?php

namespace Tests\Feature\GestionHorarios;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class InicioModuloTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        Role::findOrCreate($rol, 'web');
        $u = User::factory()->create();
        $u->assignRole($rol);

        return $u;
    }

    public function test_visitante_solo_ve_la_portada_publica(): void
    {
        $this->withoutVite();
        $this->get('/gestion-horarios')->assertOk()->assertDontSee(route('gestion-horarios.administracion'));
    }

    public function test_secretaria_ve_la_planificacion_institucional(): void
    {
        $this->withoutVite();
        $this->actingAs($this->usuario('secretaria'))->get('/gestion-horarios')->assertOk()->assertSee(route('gestion-horarios.administracion'));
    }

    public function test_director_ve_la_planificacion_institucional(): void
    {
        $this->withoutVite();
        $this->actingAs($this->usuario('director_escuela'))->get('/gestion-horarios')->assertOk()->assertSee(route('gestion-horarios.administracion'));
    }

    public function test_usuario_sin_rol_no_ve_accesos_administrativos(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create())->get('/gestion-horarios')->assertOk()->assertDontSee(route('gestion-horarios.administracion'));
    }

    public function test_roles_administrativos_no_requieren_un_permiso_duplicado(): void
    {
        $this->withoutVite();
        foreach (['secretaria', 'director_escuela'] as $rol) {
            $this->actingAs($this->usuario($rol))->get('/gestion-horarios/administracion')->assertOk();
        }
    }

    public function test_profesor_conserva_su_espacio_personal(): void
    {
        $this->withoutVite();
        $this->actingAs($this->usuario('profesor'))->get('/gestion-horarios')->assertOk()->assertSee(route('gestion-horarios.mi-disponibilidad'))->assertDontSee(route('gestion-horarios.administracion'));
        $this->get('/gestion-horarios/administracion')->assertForbidden();
    }

    public function test_alumno_consulta_publicaciones_sin_funciones_administrativas(): void
    {
        $this->withoutVite();
        $this->actingAs($this->usuario('alumno'))->get('/gestion-horarios')->assertOk()->assertSee(route('gestion-horarios.consulta-publicados'))->assertDontSee(route('gestion-horarios.administracion'));
        $this->get('/gestion-horarios/mi-disponibilidad')->assertForbidden();
    }
}
