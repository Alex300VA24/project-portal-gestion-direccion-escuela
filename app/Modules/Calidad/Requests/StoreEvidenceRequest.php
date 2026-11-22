<?php

namespace App\Modules\Calidad\Requests;

use App\Modules\Calidad\Services\EvidenceService;
use Illuminate\Foundation\Http\FormRequest;

/** Cargar una evidencia (archivo privado o enlace) y, opcionalmente, vincularla a un requisito. */
final class StoreEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('calidad.cargar-evidencias') === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:180'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'fuente' => ['nullable', 'string', 'max:255'],
            'archivo' => ['nullable', 'file', 'max:'.EvidenceService::MAX_KB, 'mimes:'.implode(',', EvidenceService::EXTENSIONS)],
            'url_externa' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'vigente_desde' => ['nullable', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
            'id_periodo' => ['nullable', 'integer', 'exists:pgsql.core.periodo_academico,id_periodo'],
            'permiso_acceso' => ['required', 'in:institucional,comite,restringido'],
            'id_requisito' => ['nullable', 'integer', 'exists:pgsql.calidad.requisito,id_requisito'],
            'pertinencia' => ['nullable', 'required_with:id_requisito', 'in:directa,parcial,contextual'],
            'justificacion' => ['nullable', 'required_with:id_requisito', 'string', 'max:1000'],
        ];
    }
}
