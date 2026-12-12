<?php

namespace App\Modules\TesisProyectoTesis\Requests;

use App\Modules\TesisProyectoTesis\Support\Parametros;
use Illuminate\Validation\Rule;

/**
 * Verificación con la rúbrica: la usa el asesor (ruta asesor.*) y cada jurado (ruta jurado.*).
 * Los criterios se identifican por su número de orden, no por id.
 */
final class VerificarRubricaRequest extends TesisFormRequest
{
    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        $habilidad = str_contains((string) $this->route()?->getName(), '.jurado.') ? 'verComoJurado' : 'verComoAsesor';

        return $proyecto !== null && $this->user()?->can($habilidad, $proyecto) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'marcas' => ['required', 'array', 'max:'.Parametros::RUBRICA_CRITERIOS_MAXIMOS],
            'marcas.*' => ['required', Rule::in(['cumple', 'no_cumple', 'no_aplica'])],
            'obs' => ['array', 'max:'.Parametros::RUBRICA_CRITERIOS_MAXIMOS],
            'obs.*' => ['nullable', 'string', 'max:2000'],
            'accion' => ['required', Rule::in(['observaciones', 'conformidad', 'referencial'])],
            'comentario' => ['nullable', 'string', 'max:3000'],
            'rubrica' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, string|array<string, string>> */
    public function messages(): array
    {
        return array_merge($this->mensajesBase(), [
            'accion.required' => 'No se recibió qué acción elegiste. Vuelve a pulsar «Dar conformidad», «Guardar y enviar observaciones» o «Registrar revisión intermedia».',
            'accion.in' => 'La acción elegida no es válida. Vuelve a pulsar «Dar conformidad», «Guardar y enviar observaciones» o «Registrar revisión intermedia».',
            'marcas.required' => 'Marca cada criterio de la rúbrica antes de enviar.',
            'marcas.*.required' => 'Marca cada criterio: cumple, no cumple o no aplica.',
            'marcas.*.in' => 'Marca cada criterio: cumple, no cumple o no aplica.',
            'rubrica.uuid' => 'No se reconoce la versión de la rúbrica del formulario. Recarga la página e inténtalo de nuevo.',
        ]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'marcas' => 'marcas de la rúbrica',
            'marcas.*' => 'marca del criterio',
            'obs' => 'observaciones',
            'obs.*' => 'observación del criterio',
            'accion' => 'acción',
            'comentario' => 'comentario general',
            'rubrica' => 'versión de la rúbrica',
        ];
    }
}
