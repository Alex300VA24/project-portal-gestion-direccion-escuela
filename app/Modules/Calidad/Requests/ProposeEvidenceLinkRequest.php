<?php

namespace App\Modules\Calidad\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Vincular una evidencia existente a un requisito. */
final class ProposeEvidenceLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.cargar-evidencias') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'id_evidencia_acred' => ['required', 'integer', 'exists:pgsql.calidad.evidencia_acreditacion,id_evidencia_acred'],
            'pertinencia' => ['required', 'in:directa,parcial,contextual'],
            'justificacion' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
