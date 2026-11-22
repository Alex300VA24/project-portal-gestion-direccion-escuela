<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Evaluación humana de requisitos. El historial es append-only: cada evaluación es una fila nueva.
 * Regla de fondo: `cumple` y `cumple_parcial` exigen sustento escrito y al menos una evidencia
 * vigente, validada y con vínculo aprobado. Ningún indicador ni porcentaje fija este estado.
 */
final class RequirementEvaluationService
{
    public const STATES = ['en_revision', 'cumple', 'cumple_parcial', 'no_cumple', 'no_aplica'];

    private const NEEDS_EVIDENCE = ['cumple', 'cumple_parcial'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function evaluate(int $requirementId, int $periodId, string $state, string $rationale, ?int $userId): int
    {
        if (! in_array($state, self::STATES, true)) {
            throw ValidationException::withMessages(['estado' => 'Estado de evaluación no válido.']);
        }

        if (trim($rationale) === '') {
            throw ValidationException::withMessages(['sustento' => 'El sustento es obligatorio: explique en qué se basa la evaluación.']);
        }

        return DB::transaction(function () use ($requirementId, $periodId, $state, $rationale, $userId): int {
            if (! DB::table('calidad.requisito')->where('id_requisito', $requirementId)->exists()) {
                throw ValidationException::withMessages(['id_requisito' => 'El requisito no existe.']);
            }

            if (! DB::table('core.periodo_academico')->where('id_periodo', $periodId)->exists()) {
                throw ValidationException::withMessages(['id_periodo' => 'Seleccione un periodo académico registrado.']);
            }

            if (in_array($state, self::NEEDS_EVIDENCE, true) && $this->validEvidenceCount($requirementId) === 0) {
                throw ValidationException::withMessages(['estado' => 'No se puede marcar como cumplido sin evidencia: vincule al menos una evidencia validada, vigente y con vínculo aprobado.']);
            }

            $previous = DB::table('calidad.evaluacion_requisito')
                ->where('id_requisito', $requirementId)->where('id_periodo', $periodId)
                ->orderByDesc('evaluado_en')->orderByDesc('id_evaluacion')->first();

            $row = [
                'id_requisito' => $requirementId,
                'id_periodo' => $periodId,
                'estado' => $state,
                'sustento' => trim($rationale),
                'id_evaluador' => $userId,
            ];
            $id = (int) DB::table('calidad.evaluacion_requisito')->insertGetId($row, 'id_evaluacion');
            $this->audit->record('evaluacion_requisito', $id, 'evaluar', $previous === null ? null : (array) $previous, $row, $userId);

            return $id;
        });
    }

    public function validEvidenceCount(int $requirementId): int
    {
        return (int) DB::table('calidad.requisito_evidencia as re')
            ->join('calidad.evidencia_acreditacion as e', 'e.id_evidencia_acred', '=', 're.id_evidencia_acred')
            ->where('re.id_requisito', $requirementId)
            ->where('re.estado_revision', 'aprobada')
            ->where('e.estado_validacion', 'validada')
            ->where(fn ($query) => $query->whereNull('e.vigente_hasta')->orWhere('e.vigente_hasta', '>=', now()->toDateString()))
            ->count();
    }
}
