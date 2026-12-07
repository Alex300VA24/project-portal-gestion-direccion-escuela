<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

final class InstitutionalShellTest extends TestCase
{
    public function test_the_shell_marks_the_parent_item_of_a_nested_route(): void
    {
        $this->withoutVite();

        $route = (new Route('GET', '/calidad/mapa-procesos/unt', fn () => null))
            ->name('calidad.process-map.show');
        $request = Request::create('/calidad/mapa-procesos/unt');
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        $html = Blade::render(
            '<x-app.shell title="Mapa de procesos" module="Calidad" :navigation="$navigation">Contenido</x-app.shell>',
            ['navigation' => require app_path('Modules/Calidad/navigation.php')],
        );

        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*<svg[^>]*>.*?<\/svg>\s*<span[^>]*>Mapa de procesos<\/span>/s', $html);
        $this->assertSame(1, substr_count($html, 'id="institution-friso"'));
    }

    public function test_a_user_without_the_required_role_cannot_open_the_schedule_workspace(): void
    {
        $user = User::factory()->make();
        $user->setRelation('roles', collect());

        $this->actingAs($user)
            ->get(route('gestion-horarios.administracion'))
            ->assertForbidden();
    }
}
