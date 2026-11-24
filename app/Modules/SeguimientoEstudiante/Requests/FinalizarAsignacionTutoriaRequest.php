<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class FinalizarAsignacionTutoriaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id_estudiante' => 'required|integer|min:1',
            'id_asignacion' => 'required|integer|min:1',
            'version_causa' => 'required|uuid',
            'causa' => 'required|string|max:40',
            'motivo' => 'required|string|min:10|max:1000',
            'reemplazo' => 'nullable|integer|min:1',
        ];
    }
}
