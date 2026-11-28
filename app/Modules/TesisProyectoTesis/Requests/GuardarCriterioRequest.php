<?php

namespace App\Modules\TesisProyectoTesis\Requests;

use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use App\Modules\TesisProyectoTesis\Models\Rubrica;
use Illuminate\Validation\Rule;

/**
 * Agregar o editar un criterio del borrador de la rúbrica (solo el Director, solo en el borrador).
 */
final class GuardarCriterioRequest extends TesisFormRequest
{
    public function authorize(): bool
    {
        $criterio = $this->route('criterio');
        $rubrica = $criterio instanceof CriterioRubrica
            ? $criterio->rubrica
            : Rubrica::query()->where('estado', Rubrica::BORRADOR)->first();

        return $rubrica !== null && $this->user()?->can('editar', $rubrica) === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['permite_no_aplica' => $this->boolean('permite_no_aplica')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'seccion' => ['required', 'string', 'min:2', 'max:80'],
            'descripcion' => ['required', 'string', 'min:10', 'max:1000'],
            'aplica_a' => ['required', Rule::in(CriterioRubrica::APLICA)],
            'permite_no_aplica' => ['boolean'],
            // uuid del criterio que se edita (lo envía el formulario de edición para reabrirse si hay errores).
            'criterio_editado' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, string|array<string, string>> */
    public function messages(): array
    {
        return array_merge($this->mensajesBase(), [
            'seccion.required' => 'Escribe la sección del criterio (por ejemplo, «Marco teórico»).',
            'descripcion.required' => 'Escribe la descripción del criterio.',
            'descripcion.min' => 'Describe el criterio en al menos :min caracteres.',
            'aplica_a.required' => 'Elige a qué etapa aplica: Proyecto, Tesis o ambas.',
            'aplica_a.in' => 'Elige a qué etapa aplica: Proyecto, Tesis o ambas.',
        ]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'seccion' => 'sección',
            'descripcion' => 'descripción',
            'aplica_a' => 'aplica a',
            'permite_no_aplica' => 'permite «no aplica»',
            'criterio_editado' => 'criterio',
        ];
    }
}
