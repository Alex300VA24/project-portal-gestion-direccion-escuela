<?php

namespace Tests\Feature;

use App\Models\CursoProfesor;
use App\Models\Nota;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, array $extra = []): User
    {
        $u = new User;
        $u->forceFill(array_merge([
            'name' => ucfirst($role).' '.uniqid(),
            'email' => $role.uniqid().'@portal.local',
            'password' => UserSeeder::PASSWORD,
            'role' => $role,
            'active' => true,
        ], $extra))->save();

        return $u;
    }

    public function test_invitado_es_enviado_al_login(): void
    {
        foreach (['/', '/alumno', '/director/notas', '/alumnos', '/profesor', '/secretaria'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_cada_rol_entra_a_su_panel_y_es_bloqueado_en_los_demas(): void
    {
        $paneles = [
            User::DIRECTOR => '/director',
            User::SECRETARIA => '/secretaria',
            User::PROFESOR => '/profesor',
            User::ALUMNO => '/alumno',
        ];

        foreach ($paneles as $role => $propio) {
            $this->actingAs($this->usuario($role));
            $this->get($propio)->assertOk();
            foreach ($paneles as $otroRol => $url) {
                if ($otroRol !== $role) {
                    $this->get($url)->assertForbidden();
                }
            }
        }
    }

    public function test_modulos_por_rol(): void
    {
        $this->actingAs($this->usuario(User::DIRECTOR));
        $this->get('/alumnos')->assertOk();
        $this->get('/configuracion')->assertOk();
        $this->get('/director/notas')->assertOk();

        $this->actingAs($this->usuario(User::SECRETARIA));
        $this->get('/alumnos')->assertOk();
        $this->get('/configuracion')->assertForbidden();
        $this->get('/director/notas')->assertForbidden();

        foreach ([User::PROFESOR, User::ALUMNO] as $role) {
            $this->actingAs($this->usuario($role));
            $this->get('/alumnos')->assertForbidden();
            $this->get('/api/buscar?q=lu')->assertForbidden();
            $this->get('/director/notas')->assertForbidden();
        }
    }

    public function test_alumno_registra_y_ve_sus_notas(): void
    {
        $alumno = $this->usuario(User::ALUMNO);
        $this->actingAs($alumno);

        $this->post('/alumno/notas', ['curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => '14.5'])
            ->assertRedirect(route('alumno.notas.index'));

        $this->assertDatabaseHas('notas', ['user_id' => $alumno->id, 'curso' => 'Estructura de Datos', 'periodo' => '2026-II']);
        $this->get('/alumno/notas')->assertOk()->assertSee('Estructura de Datos');
    }

    public function test_validaciones_de_nota(): void
    {
        $this->actingAs($this->usuario(User::ALUMNO));

        $this->post('/alumno/notas', ['curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => '21'])->assertSessionHasErrors('nota');
        $this->post('/alumno/notas', ['curso' => 'Curso inventado', 'periodo' => '2026-II', 'nota' => '10'])->assertSessionHasErrors('curso');
        $this->post('/alumno/notas', ['curso' => 'Estructura de Datos', 'periodo' => '2026', 'nota' => '10'])->assertSessionHasErrors('periodo');

        $ok = ['curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => '10'];
        $this->post('/alumno/notas', $ok)->assertSessionHasNoErrors();
        $this->post('/alumno/notas', $ok)->assertSessionHasErrors('curso'); // duplicado
    }

    public function test_un_alumno_no_toca_las_notas_de_otro(): void
    {
        $dueño = $this->usuario(User::ALUMNO);
        $nota = Nota::create(['user_id' => $dueño->id, 'curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => 12]);

        $this->actingAs($this->usuario(User::ALUMNO));
        $this->get("/alumno/notas/{$nota->id}/editar")->assertForbidden();
        $this->put("/alumno/notas/{$nota->id}", ['curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => 20])->assertForbidden();
        $this->delete("/alumno/notas/{$nota->id}")->assertForbidden();

        $this->assertSame(12.0, $nota->fresh()->nota);
    }

    public function test_director_solo_lee_las_notas(): void
    {
        $alumno = $this->usuario(User::ALUMNO);
        $nota = Nota::create(['user_id' => $alumno->id, 'curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => 12]);

        $this->actingAs($this->usuario(User::DIRECTOR));
        $this->get('/director/notas?alumno='.$alumno->id)->assertOk()->assertSee($alumno->email);
        $this->get('/director/notas?periodo=1999-I')->assertOk()->assertDontSee($alumno->email);

        $this->put("/alumno/notas/{$nota->id}", ['curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => 20])->assertForbidden();
        $this->delete("/alumno/notas/{$nota->id}")->assertForbidden();
        $this->assertSame(12.0, $nota->fresh()->nota);
    }

    public function test_cuenta_desactivada_no_puede_entrar(): void
    {
        $u = $this->usuario(User::PROFESOR, ['email' => 'inactivo@portal.local', 'active' => false]);

        $this->post('/login', ['email' => $u->email, 'password' => UserSeeder::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_los_cuatro_usuarios_del_seeder_inician_sesion(): void
    {
        $this->seed();

        $destinos = [
            'director@portal.local' => '/director',
            'secretaria@portal.local' => '/secretaria',
            'profesor@portal.local' => '/profesor',
            'alumno@portal.local' => '/alumno',
        ];

        foreach ($destinos as $email => $destino) {
            $this->post('/login', ['email' => $email, 'password' => 'Portal2026!'])->assertRedirect('/');
            $this->get('/')->assertRedirect($destino);
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_solo_existen_los_cuatro_roles(): void
    {
        $this->assertSame(['director', 'secretaria', 'profesor', 'alumno'], array_keys(User::ROLES));
    }

    private function notaDe(User $alumno, string $curso = 'Estructura de Datos', float $valor = 12): Nota
    {
        return Nota::create(['user_id' => $alumno->id, 'curso' => $curso, 'periodo' => '2026-II', 'nota' => $valor]);
    }

    public function test_profesor_valida_observa_y_solo_en_sus_cursos(): void
    {
        $profesor = $this->usuario(User::PROFESOR);
        CursoProfesor::create(['user_id' => $profesor->id, 'curso' => 'Estructura de Datos']);
        $alumno = $this->usuario(User::ALUMNO);
        $propia = $this->notaDe($alumno);
        $ajena = $this->notaDe($alumno, 'Física General');

        $this->actingAs($profesor);
        $this->get('/profesor/notas')->assertOk()->assertSee($alumno->email);

        $this->patch("/profesor/notas/{$propia->id}", ['estado' => 'observada'])->assertSessionHasErrors('comentario');
        $this->patch("/profesor/notas/{$propia->id}", ['estado' => 'observada', 'comentario' => 'Revisar acta'])->assertSessionHasNoErrors();
        $this->assertSame('observada', $propia->fresh()->estado);

        $this->patch("/profesor/notas/{$propia->id}", ['estado' => 'validada'])->assertSessionHasNoErrors();
        $fresca = $propia->fresh();
        $this->assertSame('validada', $fresca->estado);
        $this->assertSame($profesor->id, $fresca->revisado_por);
        $this->assertSame(12.0, $fresca->nota); // el profesor no cambia el valor

        $this->patch("/profesor/notas/{$ajena->id}", ['estado' => 'validada'])->assertForbidden();
        $this->assertSame('pendiente', $ajena->fresh()->estado);
    }

    public function test_otros_roles_no_pueden_revisar_notas(): void
    {
        $nota = $this->notaDe($this->usuario(User::ALUMNO));

        foreach ([User::ALUMNO, User::DIRECTOR, User::SECRETARIA] as $role) {
            $this->actingAs($this->usuario($role));
            $this->get('/profesor/notas')->assertForbidden();
            $this->patch("/profesor/notas/{$nota->id}", ['estado' => 'validada'])->assertForbidden();
        }
        $this->assertSame('pendiente', $nota->fresh()->estado);
    }

    public function test_nota_validada_queda_bloqueada_y_observada_vuelve_a_pendiente(): void
    {
        $alumno = $this->usuario(User::ALUMNO);
        $nota = $this->notaDe($alumno);
        $nota->forceFill(['estado' => 'validada'])->save();

        $this->actingAs($alumno);
        $this->get("/alumno/notas/{$nota->id}/editar")->assertForbidden();
        $this->delete("/alumno/notas/{$nota->id}")->assertForbidden();

        $nota->forceFill(['estado' => 'observada', 'comentario_profesor' => 'Revisar'])->save();
        $this->put("/alumno/notas/{$nota->id}", ['curso' => 'Estructura de Datos', 'periodo' => '2026-II', 'nota' => '15'])->assertSessionHasNoErrors();

        $fresca = $nota->fresh();
        $this->assertSame('pendiente', $fresca->estado);
        $this->assertNull($fresca->comentario_profesor);
        $this->assertSame(15.0, $fresca->nota);
    }

    public function test_director_filtra_por_estado_y_secretaria_no_ve_notas(): void
    {
        $alumno = $this->usuario(User::ALUMNO);
        $this->notaDe($alumno)->forceFill(['estado' => 'validada'])->save();

        $this->actingAs($this->usuario(User::DIRECTOR));
        $this->get('/director/notas?estado=validada')->assertOk()->assertSee($alumno->email);
        $this->get('/director/notas?estado=observada')->assertOk()->assertDontSee($alumno->email);

        $this->actingAs($this->usuario(User::SECRETARIA));
        $this->get('/director/notas')->assertForbidden();
        $this->get('/alumnos')->assertOk();
    }
}
