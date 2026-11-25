<?php

namespace App\Modules\GestionMatriculas\Requests;

use App\Modules\GestionMatriculas\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class RegistrarCasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['director_escuela', 'secretaria']) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'digits_between:6,12'],
            'id_curso_plan' => ['required', 'integer', function (string $atributo, mixed $valor, \Closure $fallar): void {
                if (! DB::table('core.curso_plan')->where('id_curso_plan', $valor)->exists()) {
                    $fallar('El curso no es válido.');
                }
            }],
            'veces' => ['required', 'integer', 'between:2,3'],
            'motivo' => ['required', Rule::in(Catalogos::MOTIVOS)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'codigo.required' => 'Ingresa el código del alumno.',
            'codigo.digits_between' => 'El código debe tener solo dígitos (6 a 12).',
            'id_curso_plan.required' => 'Selecciona un curso.',
            'veces.between' => 'La matrícula no regular es de segunda o tercera vez.',
            'motivo.in' => 'Selecciona un motivo de la lista.',
        ];
    }
}
