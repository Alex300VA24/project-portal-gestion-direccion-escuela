<?php

namespace App\Modules\SeguimientoEstudiante\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GuardarLoteSecretariaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ambito' => ['required', 'string', 'regex:/^[1-9][0-9]{0,18}-[1-9][0-9]{0,18}$/D'],
            'tipo' => ['required', 'in:matriculas,notas,asistencia'],
            'referencia' => ['required', 'string', 'max:150'],
            'fecha_corte' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01', 'before_or_equal:'.now('America/Lima')->toDateString()],
            'archivo' => ['required', 'file', 'max:2048'],
        ];
    }
}
