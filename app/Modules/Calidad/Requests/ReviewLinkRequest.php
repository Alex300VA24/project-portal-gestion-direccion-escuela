<?php

namespace App\Modules\Calidad\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aprobar o rechazar un vínculo (indicador–requisito o evidencia–requisito). */
final class ReviewLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.aprobar-vinculos') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:aprobar,rechazar'],
            'relacion' => ['nullable', 'in:directa,parcial,contextual'],
            'nota' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
