<?php

namespace Tests\Unit\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Contracts\ProveedorIdentidadDocente;
use App\Modules\GestionHorarios\Services\AmbitoConsultaAdministrativa;
use App\Modules\GestionHorarios\Services\ConsultaDisponibilidadPropia;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Mockery;
use RuntimeException;
use Tests\TestCase;

final class ResilienciaIdentidadInstitucionalTest extends TestCase
{
    public function test_el_contexto_academico_no_se_infiere_de_atributos_del_usuario(): void
    {
        $schema = Mockery::mock();
        $schema->shouldReceive('hasTable')->with('core.escuela_profesional')->andReturn(true);
        DB::shouldReceive('getSchemaBuilder')->andReturn($schema);
        $query = Mockery::mock();
        $query->shouldReceive('get')->andReturn(collect([(object) ['id_escuela' => 7, 'nombre' => 'Ingenieria Informatica'], (object) ['id_escuela' => 8, 'nombre' => 'Otra escuela']]));
        DB::shouldReceive('table')->with('core.escuela_profesional')->andReturn($query);
        $u = (new User)->forceFill(['id' => 15, 'id_escuela' => 8]);
        self::assertSame([7], (new AmbitoConsultaAdministrativa)->escuelas($u));
    }

    public function test_un_contexto_ambiguo_no_abre_todas_las_escuelas(): void
    {
        $schema = Mockery::mock();
        $schema->shouldReceive('hasTable')->andReturn(true);
        DB::shouldReceive('getSchemaBuilder')->andReturn($schema);
        $query = Mockery::mock();
        $query->shouldReceive('get')->andReturn(collect([(object) ['id_escuela' => 7, 'nombre' => 'Informatica A'], (object) ['id_escuela' => 8, 'nombre' => 'Informatica B']]));
        DB::shouldReceive('table')->andReturn($query);
        self::assertSame([], (new AmbitoConsultaAdministrativa)->escuelas(new User));
    }

    public function test_error_de_identidad_docente_no_activa_consultas_a_la_base(): void
    {
        $usuario = (new User)->forceFill(['id' => 15]);
        $proveedor = new class implements ProveedorIdentidadDocente
        {
            public function docenteId(User $usuario): ?int
            {
                throw new RuntimeException('No se pudo acreditar la identidad docente.');
            }
        };
        $db = Mockery::mock(ConnectionInterface::class);
        $db->shouldNotReceive('table');

        $respuesta = (new ConsultaDisponibilidadPropia($db, $proveedor))->consultar($usuario, 1);
        self::assertFalse($respuesta['acceso']);
        self::assertFalse($respuesta['periodo_valido']);
        self::assertTrue($respuesta['periodos']->isEmpty());
    }
}
