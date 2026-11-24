<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GuardarAsignacionTutoriaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id_estudiante' => ['required', 'integer', 'min:1'],
            'id_docente' => ['required', 'integer', 'min:1'],
            'id_asignacion' => ['required', 'integer', 'min:0'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
