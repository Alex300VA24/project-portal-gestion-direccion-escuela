<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Portal\PortalAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class PortalAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRoles(string ...$roles): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach ($roles as $role) {
            Role::findOrCreate($role, 'web');
            $user->assignRole($role);
        }

        return $user;
    }

    public function test_roles_for_keeps_only_roles_present_in_the_configuration(): void
    {
        $user = $this->userWithRoles('profesor', 'rol_desconocido');

        $this->assertSame(['profesor'], app(PortalAccessService::class)->rolesFor($user));
    }

    public function test_every_role_seeded_by_the_modules_has_portal_access(): void
    {
        $roles = ['director_escuela', 'secretaria', 'profesor', 'alumno', 'comite_calidad', 'director_cotecu', 'bienestar',
            'practicas_administrador', 'practicas_supervisor', 'practicas_estudiante', 'practicas_empresa'];

        foreach ($roles as $role) {
            $user = $this->userWithRoles($role);
            $service = app(PortalAccessService::class);

            $this->assertSame([$role], $service->rolesFor($user), "El rol {$role} no está en config/portal.php");
            $this->assertNotEmpty($service->modulesFor($role), "El rol {$role} no tiene módulos");
            $this->actingAs($user)->get('/dashboard')->assertOk();
        }
    }

    public function test_modules_for_a_role_start_with_the_main_module(): void
    {
        $modules = app(PortalAccessService::class)->modulesFor('alumno');

        $this->assertSame(['MAT', 'PMA', 'TES', 'PRA', 'BIE', 'SES', 'INV', 'HOR', 'CAL'], $modules->pluck('code')->all());
        $this->assertSame('Matrícula no Regular', $modules->first()['name']);
    }

    public function test_locked_modules_list_the_roles_that_have_them(): void
    {
        $locked = app(PortalAccessService::class)->lockedFor('alumno')->keyBy('code');

        $this->assertCount(2, $locked);
        $this->assertArrayNotHasKey('MAT', $locked->all());
        $this->assertContains('Director de Escuela', $locked['COT']['available_for']);
    }

    public function test_director_has_every_module_and_nothing_locked(): void
    {
        $service = app(PortalAccessService::class);

        $this->assertCount(11, $service->modulesFor('director_escuela'));
        $this->assertCount(0, $service->lockedFor('director_escuela'));
    }

    public function test_coverage_counts_enabled_and_total_per_area(): void
    {
        $coverage = app(PortalAccessService::class)->coverageFor('alumno');

        $this->assertSame(['enabled' => 3, 'total' => 4], array_intersect_key($coverage['academica'], ['enabled' => 1, 'total' => 1]));
        $this->assertSame(3, $coverage['estudiantes']['enabled']);
        $this->assertSame(1, $coverage['calidad']['enabled']);
    }

    public function test_typing_the_url_of_a_module_without_access_is_forbidden(): void
    {
        $this->actingAs($this->userWithRoles('alumno'));

        foreach (['/cotecu', '/cotecu/silabos', '/seguimiento-egresado', '/seguimiento-egresado/padron'] as $url) {
            $this->get($url)->assertForbidden()->assertSee('No tienes acceso');
        }
    }

    public function test_user_can_switch_to_a_role_they_have(): void
    {
        $user = $this->userWithRoles('profesor', 'alumno');

        $this->actingAs($user)->postJson('/portal/rol', ['role' => 'alumno'])
            ->assertOk()
            ->assertSessionHas('portal.active_role', 'alumno');
    }

    public function test_switching_to_a_role_the_user_does_not_have_is_rejected(): void
    {
        $user = $this->userWithRoles('alumno');

        $this->actingAs($user)->postJson('/portal/rol', ['role' => 'director_escuela'])->assertForbidden();
        $this->actingAs($user)->postJson('/portal/rol', ['role' => 'inventado'])->assertForbidden();
    }

    public function test_guests_cannot_switch_roles(): void
    {
        $this->postJson('/portal/rol', ['role' => 'alumno'])->assertUnauthorized();
    }

    public function test_portal_greets_the_user_and_shows_their_role(): void
    {
        $user = $this->userWithRoles('alumno');
        $user->update(['name' => 'Lucía Pérez']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Hola,')
            ->assertSee('Lucía')
            ->assertSee('Estudiante')
            ->assertSee('x-data="portalHome(', false)
            ->assertSee("x-show=\"role === 'alumno'\"", false)
            ->assertDontSee('@js(', false)
            ->assertSee('Novedades de tus módulos')
            ->assertSee('Mis cursos del período')
            ->assertDontSee('Accesos rápidos')
            ->assertSee('id="portal-splash"', false)
            ->assertSee('href="'.route('portal.modules').'"', false)
            ->assertSee('href="'.route('portal.help').'"', false)
            ->assertSee('href="'.route('gestion-matriculas.alumno.notas').'"', false)
            ->assertDontSee('href="'.route('cotecu.index').'"', false)
            ->assertDontSee('Página de inicio pública')
            ->assertDontSee('Preferencias de lectura')
            ->assertDontSee('Módulos de tu rol');

        $this->get(route('portal.modules'))->assertOk()
            ->assertSee('Accesos directos')
            ->assertSee('href="'.route('gestion-matriculas.alumno.notas').'"', false)
            ->assertDontSee('href="'.route('cotecu.index').'"', false);

        $this->get(route('portal.help'))->assertOk()
            ->assertSee('Ayuda del portal')
            ->assertSee('Perfil y sesión');
    }

    public function test_module_switcher_uses_the_active_role_and_direct_destinations(): void
    {
        $user = $this->userWithRoles('director_escuela', 'alumno');

        $this->actingAs($user)->withSession(['portal.active_role' => 'director_escuela'])
            ->get(route('gestion-matriculas.index'))
            ->assertRedirect(route('gestion-matriculas.coordinacion.index'));

        $this->get(route('calidad.home'))
            ->assertOk()
            ->assertSee('aria-controls="institution-module-dialog"', false)
            ->assertSee('href="'.route('gestion-matriculas.coordinacion.index').'"', false);

        $this->withSession(['portal.active_role' => 'alumno'])->get(route('calidad.home'))
            ->assertOk()
            ->assertSee('href="'.route('gestion-matriculas.alumno.notas').'"', false)
            ->assertDontSee('href="'.route('gestion-matriculas.coordinacion.index').'"', false);
    }
}
