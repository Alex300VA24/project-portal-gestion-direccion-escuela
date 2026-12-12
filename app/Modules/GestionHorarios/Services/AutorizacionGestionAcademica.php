<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;

final class AutorizacionGestionAcademica
{
    public function permite(User $usuario): bool
    {
        return $usuario->hasAnyRole(['director_escuela', 'secretaria']);
    }

    public function exigir(User $usuario): void
    {
        abort_unless($this->permite($usuario), 403);
    }
}
