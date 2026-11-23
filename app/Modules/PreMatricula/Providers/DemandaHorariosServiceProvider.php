<?php

namespace App\Modules\PreMatricula\Providers;

use App\Modules\GestionHorarios\Contracts\IdentidadCursoPlan;
use App\Modules\GestionHorarios\Contracts\ProveedorDemandaAcademica;
use App\Modules\GestionHorarios\Demand\IdentidadCursoPlanInstitucional;
use App\Modules\PreMatricula\Services\DemandaParaHorarios;
use Illuminate\Support\ServiceProvider;

/** Conecta la demanda de Prematrícula con el contrato de Gestión de Horarios. */
final class DemandaHorariosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProveedorDemandaAcademica::class, DemandaParaHorarios::class);
        $this->app->bind(IdentidadCursoPlan::class, IdentidadCursoPlanInstitucional::class);
    }
}
