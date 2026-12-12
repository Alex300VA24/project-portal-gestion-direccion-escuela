<?php

namespace App\Modules\TesisProyectoTesis\Requests;

use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use App\Modules\TesisProyectoTesis\Models\Rubrica;

/**
 * Acciones de la rúbrica sin datos de formulario: crear borrador, quitar o restaurar un criterio y descartar.
 * Solo autoriza: crear exige RubricaPolicy::gestionar; el resto, editar el borrador al que pertenece.
 */
final class AccionRubricaRequest extends TesisFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        if (str_ends_with((string) $this->route()?->getName(), '.borrador.crear')) {
            return $user->can('gestionar', Rubrica::class);
        }

        $criterio = $this->route('criterio');
        $rubrica = $criterio instanceof CriterioRubrica
            ? $criterio->rubrica
            : Rubrica::query()->where('estado', Rubrica::BORRADOR)->first();

        return $rubrica !== null && $user->can('editar', $rubrica);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    /** @return array<string, string|array<string, string>> */
    public function messages(): array
    {
        return $this->mensajesBase();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['criterio' => 'criterio'];
    }
}
