<?php

namespace App\Modules\Calidad\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Registrar la medición de un indicador (numerador y denominador; el resultado lo calcula el motor). */
final class StoreMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.registrar-mediciones') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'id_periodo' => ['required', 'integer', 'exists:pgsql.core.periodo_academico,id_periodo'],
            'cohorte' => ['nullable', 'string', 'max:40'],
            'numerador' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'denominador' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'observacion' => ['nullable', 'string', 'max:1000'],
            'id_evidencia_acred' => ['nullable', 'integer', 'exists:pgsql.calidad.evidencia_acreditacion,id_evidencia_acred'],
        ];
    }
}
