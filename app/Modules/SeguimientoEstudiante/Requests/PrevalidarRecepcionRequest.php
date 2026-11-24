<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PrevalidarRecepcionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tipo' => ['required', 'in:matriculas,notas,asistencia'],
            'archivo' => ['required', 'file', 'max:2048'],
        ];
    }
}
