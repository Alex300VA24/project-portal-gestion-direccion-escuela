<?php

namespace App\Modules\TesisProyectoTesis\Requests;

use App\Modules\TesisProyectoTesis\Models\Rubrica;

/**
 * Publicar el borrador como nueva versión vigente: exige la confirmación explícita del Director.
 */
final class PublicarRubricaRequest extends TesisFormRequest
{
    public function authorize(): bool
    {
        $borrador = Rubrica::query()->where('estado', Rubrica::BORRADOR)->first();

        return $borrador !== null && $this->user()?->can('editar', $borrador) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'confirmar' => ['required', 'accepted'],
            'nota' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string|array<string, string>> */
    public function messages(): array
    {
        return array_merge($this->mensajesBase(), [
            'confirmar.required' => 'Marca la casilla de confirmación para publicar la nueva versión.',
            'confirmar.accepted' => 'Marca la casilla de confirmación para publicar la nueva versión.',
        ]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'confirmar' => 'confirmación',
            'nota' => 'resumen de cambios',
        ];
    }
}
