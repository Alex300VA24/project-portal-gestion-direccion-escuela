<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use App\Shared\Models\Core\PlanEstudios;
use Illuminate\Database\Eloquent\Builder;

final class AmbitoPlanes
{
    public function consultar(?User $usuario): Builder
    {
        return PlanEstudios::query()->whereIn('id_escuela', ContextoAcademicoHorarios::escuelas());
    }

    public function contiene(?User $usuario, int $idPlan): bool
    {
        return $idPlan > 0 && $this->consultar($usuario)->where('id_plan', $idPlan)->exists();
    }
}
