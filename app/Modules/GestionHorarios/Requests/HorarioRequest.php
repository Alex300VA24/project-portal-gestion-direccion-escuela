<?php

namespace App\Modules\GestionHorarios\Requests;

use App\Shared\Requests\ModuleRequest;

final class HorarioRequest extends ModuleRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['director_escuela', 'secretaria']) ?? false;
    }
}
