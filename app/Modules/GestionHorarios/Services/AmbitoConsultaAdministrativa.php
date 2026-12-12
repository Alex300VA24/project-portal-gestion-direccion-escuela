<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;

/** Adaptador de las consultas anteriores al contexto académico del portal. */
final class AmbitoConsultaAdministrativa
{
    public function escuelas(User $usuario): array
    {
        return ContextoAcademicoHorarios::escuelas();
    }
}
