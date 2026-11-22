<?php

namespace App\Modules\Calidad\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Proponer un vínculo indicador–requisito con nivel y justificación. */
final class ProposeIndicatorLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.proponer-vinculos') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'id_indicador' => ['required', 'integer', 'exists:pgsql.calidad.indicador,id_indicador'],
            'relacion' => ['required', 'in:directa,parcial,contextual'],
            'justificacion' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
