<?php

namespace App\Modules\Calidad\Requests;

use App\Modules\Calidad\Services\RequirementEvaluationService;
use Illuminate\Foundation\Http\FormRequest;

/** Evaluar el cumplimiento de un requisito (juicio humano con sustento). */
final class EvaluateRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.evaluar-requisitos') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'id_periodo' => ['required', 'integer', 'exists:pgsql.core.periodo_academico,id_periodo'],
            'estado' => ['required', 'in:'.implode(',', RequirementEvaluationService::STATES)],
            'sustento' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }
}
