<?php

namespace App\Modules\GestionMatriculas\Requests;

use App\Modules\GestionMatriculas\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class EntradaBitacoraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['director_escuela', 'secretaria']) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_caso' => ['required', 'integer', function (string $atributo, mixed $valor, \Closure $fallar): void {
                if (! DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $valor)->exists()) {
                    $fallar('El caso no existe.');
                }
            }],
            'categoria' => ['required', Rule::in(Catalogos::CATEGORIAS)],
            'motivo' => ['required', Rule::in(Catalogos::MOTIVOS)],
            'titulo' => ['required', 'string', 'max:90'],
            'observacion' => ['required', 'string', 'min:5', 'max:1500'],
            'acuerdo' => ['nullable', 'string', 'max:600'],
            'fecha_seguimiento' => ['nullable', 'date', 'after_or_equal:today'],
            'fuente' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'titulo.required' => 'Escribe un título breve para la entrada.',
            'observacion.required' => 'Describe la situación.',
            'observacion.min' => 'La observación es demasiado corta.',
            'fecha_seguimiento.after_or_equal' => 'La fecha de revisión no puede ser pasada.',
        ];
    }
}
