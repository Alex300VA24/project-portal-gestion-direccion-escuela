<?php

namespace App\Providers;

use App\Modules\GestionHorarios\Contracts\IdentidadCursoPlan;
use App\Modules\GestionHorarios\Contracts\ProveedorDemandaAcademica;
use App\Modules\GestionHorarios\Demand\IdentidadCursoPlanInstitucional;
use App\Shared\Services\Integraciones\DemandaPrematriculaParaHorarios;
use Illuminate\Support\ServiceProvider;

/** Conecta Gestión de Horarios con sus fuentes: la demanda viene de Prematrícula. */
final class IntegracionHorariosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProveedorDemandaAcademica::class, DemandaPrematriculaParaHorarios::class);
        $this->app->bind(IdentidadCursoPlan::class, IdentidadCursoPlanInstitucional::class);
    }
}
