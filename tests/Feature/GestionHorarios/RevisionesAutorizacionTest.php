<?php

namespace Tests\Feature\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Livewire\RevisionesOferta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RevisionesAutorizacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_contexto_academico_ausente_no_simula_una_escuela(): void
    {
        Role::findOrCreate('secretaria', 'web')->givePermissionTo(Permission::findOrCreate('gestion-horarios.view', 'web'));
        $usuario = User::factory()->create();
        $usuario->assignRole('secretaria');

        Livewire::actingAs($usuario)->test(RevisionesOferta::class)
            ->assertSee('No hay un contexto académico de Informática registrado')
            ->assertDontSee('No hay revisiones registradas');
    }
}
