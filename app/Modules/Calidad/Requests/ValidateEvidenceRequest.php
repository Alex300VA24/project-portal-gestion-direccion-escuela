<?php

namespace App\Modules\Calidad\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validar, observar o rechazar una evidencia cargada. */
final class ValidateEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.validar-evidencias') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:validar,observar,rechazar'],
            'nota' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
