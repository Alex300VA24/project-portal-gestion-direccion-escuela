<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ModularRouteTest extends TestCase
{
    public function test_seguimiento_routes_require_the_portal_session(): void
    {
        $this->get(route('seguimiento-estudiante.index'))->assertRedirect(route('login'));
        $this->get(route('seguimiento-estudiante.expediente', 1))->assertRedirect(route('login'));
        $this->post(route('seguimiento-estudiante.solicitudes.tutoria.store', 1))->assertRedirect(route('login'));
        $this->getJson(route('api.seguimiento-estudiante.index'))->assertUnauthorized();
    }

    public function test_cotecu_requires_the_portal_session(): void
    {
        $this->get('/cotecu')->assertRedirect(route('login'));
        $this->getJson('/api/cotecu')->assertUnauthorized();
        $this->assertSame(url('/cotecu'), route('cotecu.index'));
    }

    #[DataProvider('modules')]
    public function test_each_module_exposes_a_named_web_route(
        string $slug,
        string $name,
        string $schema,
    ): void {
        $visibleName = $slug === 'gestion-matriculas' ? 'Matrícula no Regular' : $name;

        $this->get('/'.$slug)
            ->assertOk()
            ->assertSee($visibleName)
            ->assertSee($schema);

        $this->assertSame(url('/'.$slug), route($slug.'.index'));
    }

    #[DataProvider('modules')]
    public function test_each_module_exposes_an_api_route(
        string $slug,
        string $name,
        string $schema,
    ): void {
        $this->getJson('/api/'.$slug)
            ->assertOk()
            ->assertExactJson([
                'module' => $name,
                'schema' => $schema,
            ]);
    }

    /** @return array<string, array{string, string, string}> */
    public static function modules(): array
    {
        return [
            'prematricula' => ['pre-matricula', 'Pre Matrícula', 'prematricula'],
            'bienestar' => ['bienestar', 'Bienestar', 'bienestar'],
            'calidad' => ['calidad', 'Calidad', 'calidad'],
            'gestion_horarios' => ['gestion-horarios', 'Gestión de Horarios', 'gestion_horarios'],
            'gestion_practicas' => ['gestion-practicas', 'Gestión de Prácticas', 'gestion_practicas'],
            'tesis' => ['tesis-proyecto-tesis', 'Tesis y Proyecto de Tesis', 'tesis'],
            'gestion_matriculas' => ['gestion-matriculas', 'Matricular no Regular', 'gestion_matriculas'],
            'seguimiento_egresado' => ['seguimiento-egresado', 'Seguimiento al Egresado', 'seguimiento_egresado'],
        ];
    }
}
