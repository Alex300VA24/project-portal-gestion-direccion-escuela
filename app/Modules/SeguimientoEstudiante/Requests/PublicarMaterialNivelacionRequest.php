<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PublicarMaterialNivelacionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['visible' => ['required', 'boolean']];
    }
}
