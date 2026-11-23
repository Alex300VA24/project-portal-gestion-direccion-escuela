<?php

namespace App\Shared\Services\Integraciones;

use App\Modules\GestionHorarios\Contracts\ProveedorDemandaAcademica;
use App\Modules\PreMatricula\Services\DemandaParaHorarios;

/**
 * Punto de integración Prematrícula -> Gestión de Horarios.
 *
 * Los módulos no pueden importarse entre sí (ModuleStructureTest), así que este adaptador vive en
 * app/Shared: cumple el contrato que declaró Horarios y delega en el servicio de Prematrícula, que es
 * quien conoce su propio esquema.
 */
final class DemandaPrematriculaParaHorarios implements ProveedorDemandaAcademica
{
    public function __construct(private readonly DemandaParaHorarios $demanda) {}

    public function obtener(int $escuela, int $periodo): array
    {
        return $this->demanda->obtener($escuela, $periodo);
    }
}
