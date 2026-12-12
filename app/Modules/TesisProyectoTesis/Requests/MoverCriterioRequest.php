<?php

namespace App\Modules\TesisProyectoTesis\Requests;

use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use Illuminate\Validation\Rule;

/**
 * Subir o bajar un criterio en el borrador de la rúbrica.
 */
final class MoverCriterioRequest extends TesisFormRequest
{
    public function authorize(): bool
    {
        $criterio = $this->route('criterio');

        return $criterio instanceof CriterioRubrica && $criterio->rubrica !== null
            && $this->user()?->can('editar', $criterio->rubrica) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'direccion' => ['required', Rule::in(['subir', 'bajar'])],
        ];
    }

    /** @return array<string, string|array<string, string>> */
    public function messages(): array
    {
        return array_merge($this->mensajesBase(), [
            'direccion.required' => 'No se recibió si querías subir o bajar el criterio. Vuelve a pulsar la flecha.',
            'direccion.in' => 'No se recibió si querías subir o bajar el criterio. Vuelve a pulsar la flecha.',
        ]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['direccion' => 'dirección'];
    }
}
