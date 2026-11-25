<?php

namespace App\Modules\GestionMatriculas\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GuardarNotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('profesor') === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'notas' => ['required', 'array'],
            'notas.*' => ['array'],
            'notas.*.*' => ['nullable', 'numeric', 'between:0,20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'notas.*.*.numeric' => 'Las notas deben ser números.',
            'notas.*.*.between' => 'Las notas deben estar entre 0 y 20.',
        ];
    }
}
