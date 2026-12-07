<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class PortalNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_is_public_and_offers_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee(route('login'), false)
            ->assertDontSee('/gestion-matriculas', false);
    }

    public function test_authenticated_users_are_redirected_from_landing_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_quality_workspace_requires_authentication(): void
    {
        $this->get('/calidad/home')
            ->assertRedirect('/login');
    }

    public function test_login_uses_the_institutional_experience(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Bienvenido de nuevo.')
            ->assertSee('Correo institucional')->assertSee('Regresar')
            ->assertSee('Ingresar al portal');
    }

    public function test_development_accounts_are_seeded_with_their_roles(): void
    {
        $this->seed();

        $expectedAccounts = [
            'director@portal.local' => 'director_escuela',
            'secretaria@portal.local' => 'secretaria',
            'profesor@portal.local' => 'profesor',
            'alumno@portal.local' => 'alumno',
        ];

        foreach ($expectedAccounts as $email => $role) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->assertTrue(Hash::check('Portal2026!', $user->password));
            $this->assertTrue($user->hasRole($role));
            $this->assertNotNull($user->email_verified_at);
        }
    }

    public function test_verified_user_can_open_portal_and_quality_routes(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Hola,')
            ->assertSee('no tiene un rol asignado')
            ->assertDontSee('Web Institucional');

        // Sin rol no se entra a un módulo ni escribiendo su dirección.
        $this->actingAs($user)->get('/calidad/home')->assertForbidden();

        Role::findOrCreate('director_escuela', 'web');
        $user->assignRole('director_escuela');

        $this->actingAs($user)->get('/calidad/home')
            ->assertOk()
            ->assertSee('Calidad y Acreditación');

        // La ruta anterior redirige a Calidad UNT; cada marco tiene su propio mapa.
        $this->actingAs($user)->get('/calidad/mapa-procesos')
            ->assertRedirect('/calidad/mapa-procesos/unt');

        foreach (['unt', 'icacit', 'sineace'] as $marco) {
            $this->actingAs($user)->get("/calidad/mapa-procesos/{$marco}")
                ->assertOk()
                ->assertSee('Mapa de procesos');
        }

        foreach (['unt', 'icacit', 'sineace', 'extras'] as $marco) {
            $this->actingAs($user)->get("/calidad/indicadores/{$marco}")
                ->assertOk()
                ->assertSee('Indicadores');
        }
    }
}
