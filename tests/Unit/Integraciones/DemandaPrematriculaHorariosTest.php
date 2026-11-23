<?php

namespace Tests\Unit\PreMatricula;

use App\Modules\GestionHorarios\Demand\InstantaneaDemanda;
use App\Modules\PreMatricula\Services\DemandaParaHorarios;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class DemandaPrematriculaHorariosTest extends TestCase
{
    private function ahora(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-23 10:00:00', 'America/Lima');
    }

    public function test_arma_la_captura_con_la_forma_que_exige_horarios(): void
    {
        $datos = DemandaParaHorarios::armar(3, 7, [
            ['id_curso_plan' => 11, 'id_plan' => 2, 'id_curso' => 5, 'total' => 10, 'manana' => 4, 'tarde' => 3],
        ], '2026-11-20 08:00:00-05', true, $this->ahora());

        $this->assertTrue($datos['completa']);
        $this->assertSame(3, $datos['escuela']);
        $this->assertSame(7, $datos['periodo']);
        $this->assertSame('2026-11-23T10:00:00-05:00', $datos['capturada_en']);
        $this->assertSame(CarbonImmutable::parse('2026-11-20 08:00:00-05')->getTimestamp(), $datos['version']);

        $instantanea = InstantaneaDemanda::desdeArray(['periodo' => 7, 'version' => $datos['version'], 'cursos' => $datos['cursos']]);
        $this->assertCount(1, $instantanea->cursos);
    }

    public function test_las_preferencias_nunca_superan_el_total(): void
    {
        $datos = DemandaParaHorarios::armar(1, 1, [
            ['id_curso_plan' => 1, 'id_plan' => 1, 'id_curso' => 1, 'total' => 5, 'manana' => 9, 'tarde' => 9],
        ], null, true, $this->ahora());

        $this->assertSame([5, 0], [$datos['cursos'][0]['manana'], $datos['cursos'][0]['tarde']]);
        InstantaneaDemanda::desdeArray(['periodo' => 1, 'version' => $datos['version'], 'cursos' => $datos['cursos']]);
    }

    public function test_sin_envios_la_version_es_uno_y_respeta_el_estado_de_completitud(): void
    {
        $datos = DemandaParaHorarios::armar(1, 1, [], null, false, $this->ahora());

        $this->assertSame(1, $datos['version']);
        $this->assertFalse($datos['completa']);
        $this->assertSame([], $datos['cursos']);
    }
}
