<?php

namespace App\Modules\Calidad\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validar u observar el dato de una medición ya registrada. */
final class ValidateMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.validar-evidencias') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:validar,observar'],
        ];
    }
}
