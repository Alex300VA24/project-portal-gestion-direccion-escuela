<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class AdjuntarMaterialNivelacionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'titulo' => ['required', 'string', 'max:150'],
            'visible' => ['sometimes', 'boolean'],
        ];
    }
}
