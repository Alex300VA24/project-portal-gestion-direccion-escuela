<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Vínculos N:M con procedencia, justificación y nivel (directa|parcial|contextual):
 * indicador–requisito y evidencia–requisito. Proponer y aprobar son pasos humanos distintos;
 * un vínculo propuesto o aprobado nunca implica que el requisito se cumpla.
 */
final class TraceabilityService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @return int id_vinculo */
    public function proposeIndicatorLink(int $requirementId, int $indicatorId, string $relation, string $justification, ?int $userId): int
    {
        $this->assertRelation($relation);

        return DB::transaction(function () use ($requirementId, $indicatorId, $relation, $justification, $userId): int {
            if (! DB::table('calidad.requisito')->where('id_requisito', $requirementId)->exists()
                || ! DB::table('calidad.indicador')->where('id_indicador', $indicatorId)->exists()) {
                throw ValidationException::withMessages(['id_indicador' => 'El requisito o el indicador no existe.']);
            }

            if (DB::table('calidad.requisito_indicador')->where('id_requisito', $requirementId)->where('id_indicador', $indicatorId)->exists()) {
                throw ValidationException::withMessages(['id_indicador' => 'Ese indicador ya está vinculado a este requisito.']);
            }

            $row = [
                'id_requisito' => $requirementId,
                'id_indicador' => $indicatorId,
                'relacion' => $relation,
                'justificacion' => trim($justification),
                'fuente' => 'Propuesta manual en el sistema',
                'estado_revision' => 'pendiente',
                'propuesto_por' => $userId,
            ];
            $id = (int) DB::table('calidad.requisito_indicador')->insertGetId($row, 'id_vinculo');
            $this->audit->record('requisito_indicador', $id, 'proponer', null, $row, $userId);

            return $id;
        });
    }

    public function reviewIndicatorLink(int $linkId, string $decision, ?string $relation, ?string $note, ?int $userId): void
    {
        $state = $this->decisionState($decision);

        if ($relation !== null) {
            $this->assertRelation($relation);
        }

        DB::transaction(function () use ($linkId, $state, $relation, $note, $userId): void {
            $link = DB::table('calidad.requisito_indicador')->where('id_vinculo', $linkId)->lockForUpdate()->first();

            if ($link === null) {
                throw ValidationException::withMessages(['id_vinculo' => 'El vínculo no existe.']);
            }

            if ($state === 'rechazada' && trim((string) $note) === '') {
                throw ValidationException::withMessages(['nota' => 'Indique el motivo del rechazo.']);
            }

            $changes = [
                'estado_revision' => $state,
                'relacion' => $relation ?? $link->relacion,
                'revisado_por' => $userId,
                'revisado_en' => now(),
                'justificacion' => $note !== null && trim($note) !== '' ? $link->justificacion."\nRevisión: ".trim($note) : $link->justificacion,
            ];
            DB::table('calidad.requisito_indicador')->where('id_vinculo', $linkId)->update($changes);
            $this->audit->record('requisito_indicador', $linkId, $state === 'aprobada' ? 'aprobar' : 'rechazar', (array) $link, $changes, $userId);
        });
    }

    /** @return int id_vinculo_evidencia */
    public function proposeEvidenceLink(int $requirementId, int $evidenceId, string $relevance, string $justification, ?int $userId): int
    {
        $this->assertRelation($relevance);

        return DB::transaction(function () use ($requirementId, $evidenceId, $relevance, $justification, $userId): int {
            if (! DB::table('calidad.requisito')->where('id_requisito', $requirementId)->exists()
                || ! DB::table('calidad.evidencia_acreditacion')->where('id_evidencia_acred', $evidenceId)->exists()) {
                throw ValidationException::withMessages(['id_evidencia_acred' => 'El requisito o la evidencia no existe.']);
            }

            if (DB::table('calidad.requisito_evidencia')->where('id_requisito', $requirementId)->where('id_evidencia_acred', $evidenceId)->exists()) {
                throw ValidationException::withMessages(['id_evidencia_acred' => 'Esa evidencia ya está vinculada a este requisito.']);
            }

            $row = [
                'id_requisito' => $requirementId,
                'id_evidencia_acred' => $evidenceId,
                'pertinencia' => $relevance,
                'justificacion' => trim($justification),
                'estado_revision' => 'pendiente',
                'vinculado_por' => $userId,
            ];
            $id = (int) DB::table('calidad.requisito_evidencia')->insertGetId($row, 'id_vinculo_evidencia');
            $this->audit->record('requisito_evidencia', $id, 'vincular', null, $row, $userId);

            return $id;
        });
    }

    public function reviewEvidenceLink(int $linkId, string $decision, ?string $note, ?int $userId): void
    {
        $state = $this->decisionState($decision);

        DB::transaction(function () use ($linkId, $state, $note, $userId): void {
            $link = DB::table('calidad.requisito_evidencia')->where('id_vinculo_evidencia', $linkId)->lockForUpdate()->first();

            if ($link === null) {
                throw ValidationException::withMessages(['id_vinculo' => 'El vínculo no existe.']);
            }

            if ($state === 'rechazada' && trim((string) $note) === '') {
                throw ValidationException::withMessages(['nota' => 'Indique el motivo del rechazo.']);
            }

            $changes = [
                'estado_revision' => $state,
                'validado_por' => $userId,
                'validado_en' => now(),
                'justificacion' => $note !== null && trim($note) !== '' ? $link->justificacion."\nRevisión: ".trim($note) : $link->justificacion,
            ];
            DB::table('calidad.requisito_evidencia')->where('id_vinculo_evidencia', $linkId)->update($changes);
            $this->audit->record('requisito_evidencia', $linkId, $state === 'aprobada' ? 'aprobar' : 'rechazar', (array) $link, $changes, $userId);
        });
    }

    private function assertRelation(string $relation): void
    {
        if (! in_array($relation, ['directa', 'parcial', 'contextual'], true)) {
            throw ValidationException::withMessages(['relacion' => 'La relación debe ser directa, parcial o contextual.']);
        }
    }

    private function decisionState(string $decision): string
    {
        return match ($decision) {
            'aprobar' => 'aprobada',
            'rechazar' => 'rechazada',
            default => throw ValidationException::withMessages(['decision' => 'Decisión no válida.']),
        };
    }
}
