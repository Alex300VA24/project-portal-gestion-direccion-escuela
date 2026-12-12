<?php

namespace Tests\Feature\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Services\AmbitoConsultaAdministrativa;
use App\Modules\GestionHorarios\Services\ContextoAcademicoHorarios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AislaEsquemas;
use Tests\TestCase;

final class AmbitoEscuelaTest extends TestCase
{
    use AislaEsquemas,RefreshDatabase;

    private function contexto(): void
    {
        config(['gestion_horarios_integracion.escuela_codigo' => '']);
        $this->aislarEsquema('core');
        DB::statement('CREATE TABLE core.escuela_profesional(id_escuela bigint,nombre text)');
        DB::table('core.escuela_profesional')->insert([['id_escuela' => 7, 'nombre' => 'Ingenieria Informatica'], ['id_escuela' => 8, 'nombre' => 'Otra escuela']]);
    }

    public function test_la_escuela_procede_del_contexto_academico(): void
    {
        $this->contexto();
        self::assertSame([7], ContextoAcademicoHorarios::escuelas());
    }

    public function test_atributos_del_usuario_no_amplian_el_contexto(): void
    {
        $this->contexto();
        $u = (new User)->forceFill(['id_escuela' => 8]);
        self::assertSame([7], (new AmbitoConsultaAdministrativa)->escuelas($u));
    }

    public function test_contexto_ambiguo_no_abre_otras_escuelas(): void
    {
        $this->contexto();
        DB::table('core.escuela_profesional')->insert(['id_escuela' => 9, 'nombre' => 'Informatica duplicada']);
        self::assertSame([], ContextoAcademicoHorarios::escuelas());
    }
    public function test_codigo_explicito_resuelve_ambiguedad_sin_ampliar_ambito(): void
    {
        $this->contexto();
        DB::statement('ALTER TABLE core.escuela_profesional ADD COLUMN codigo text');
        DB::table('core.escuela_profesional')->where('id_escuela', 7)->update(['codigo' => 'EP-INF']);
        DB::table('core.escuela_profesional')->where('id_escuela', 8)->update(['codigo' => 'OTRA']);
        DB::table('core.escuela_profesional')->insert(['id_escuela' => 9, 'nombre' => 'Informatica duplicada', 'codigo' => 'EPII']);
        config(['gestion_horarios_integracion.escuela_codigo' => 'EP-INF']);
        self::assertSame([7], ContextoAcademicoHorarios::escuelas());
        config(['gestion_horarios_integracion.escuela_codigo' => 'OTRA']);
        self::assertSame([], ContextoAcademicoHorarios::escuelas());
        config(['gestion_horarios_integracion.escuela_codigo' => 'INEXISTENTE']);
        self::assertSame([], ContextoAcademicoHorarios::escuelas());
    }
}
