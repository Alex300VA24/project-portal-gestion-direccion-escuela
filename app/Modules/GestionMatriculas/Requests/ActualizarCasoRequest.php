<?php

namespace App\Modules\GestionMatriculas\Requests;

use App\Modules\GestionMatriculas\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ActualizarCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['director_escuela', 'secretaria']) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['sometimes', Rule::in(Catalogos::ESTADOS)],
            'motivo' => ['sometimes', Rule::in(Catalogos::MOTIVOS)],
        ];
    }
}
