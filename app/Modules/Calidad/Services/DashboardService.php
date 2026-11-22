<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Resumen de Inicio. Distingue tres cosas que no se mezclan:
 *  1. cobertura de catálogo (qué está cargado frente a lo esperado),
 *  2. avance documental (indicadores, evidencias, evaluaciones humanas),
 *  3. acreditación oficial (que este sistema nunca declara).
 * Si no hay datos reales, devuelve ceros explícitos o colecciones vacías; no inventa cifras.
 */
final class DashboardService
{
    public function __construct(
        private readonly CalidadReadService $read,
        private readonly FrameworkService $frameworks,
        private readonly IndicatorCatalogService $indicators,
        private readonly RequirementMapService $requirements,
    ) {}

    /** @return array<string, mixed> */
    public function overview(?int $periodId): array
    {
        $periods = $this->read->periods();
        $period = $this->read->period($periodId);
        $pid = $period?->id_periodo;

        $untRows = $this->indicators->indicatorRows('UNT', $pid);
        $icacit = $this->requirements->nodes('ICACIT', $pid);
        $sineace = $this->requirements->nodes('SINEACE', $pid);
        $catalog = $this->frameworks->catalogStatus();

        return [
            'databaseReady' => $this->frameworks->ready(),
            'periods' => $periods,
            'period' => $period,
            'catalog' => $catalog,
            'unt' => [
                'total' => $untRows->count(),
                'expected' => (int) ($catalog->get('UNT')['alcance']['indicadores'] ?? 0),
                'measured' => $untRows->whereNotNull('value')->count(),
                'formula_verified' => $untRows->where('validation', 'verificado')->count(),
                'with_target' => $untRows->whereNotNull('target')->count(),
                'targets_reached' => $untRows->where('target_state', IndicatorEngine::TARGET_REACHED)->count(),
                'targets_missed' => $untRows->where('target_state', IndicatorEngine::TARGET_MISSED)->count(),
                'processes' => $untRows->pluck('process_code')->filter()->unique()->count(),
            ],
            'icacit' => $this->requirements->stats($icacit),
            'sineace' => $this->requirements->stats($sineace),
            'extras' => $this->indicators->indicatorRows('EXTRA', $pid)->count(),
            'evidence' => $this->evidenceSummary(),
            'gaps' => [
                'requirements' => $icacit->concat($sineace)->filter(fn (array $node): bool => in_array($node['state'], ['sin_indicador', 'sin_medicion', 'sin_evidencia'], true))->count(),
                'without_evidence' => $icacit->concat($sineace)->where('evidences', 0)->count(),
                'open_catalog' => $this->frameworks->pendientes()->where('estado', '!=', 'resuelto')->count(),
            ],
            'improvements' => $this->read->improvementRows()->take(5)->values(),
            'improvementTotals' => $this->improvementTotals(),
            'notices' => $this->notices($catalog),
            'recent' => $this->recentMeasurements(),
        ];
    }

    /** @return array<string, int> */
    private function evidenceSummary(): array
    {
        $empty = ['total' => 0, 'pending_validation' => 0, 'expired' => 0, 'unlinked' => 0];

        if (! $this->frameworks->ready()) {
            return $empty;
        }

        try {
            $row = DB::selectOne(<<<'SQL'
                SELECT count(*) AS total,
                       count(*) FILTER (WHERE e.estado_validacion = 'pendiente') AS pending_validation,
                       count(*) FILTER (WHERE e.vigente_hasta IS NOT NULL AND e.vigente_hasta < CURRENT_DATE) AS expired,
                       count(*) FILTER (WHERE NOT EXISTS (
                           SELECT 1 FROM calidad.requisito_evidencia re WHERE re.id_evidencia_acred = e.id_evidencia_acred
                       )) AS unlinked
                FROM calidad.evidencia_acreditacion e
                SQL);

            return [
                'total' => (int) $row->total,
                'pending_validation' => (int) $row->pending_validation,
                'expired' => (int) $row->expired,
                'unlinked' => (int) $row->unlinked,
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    /** @return array{plans: int, in_progress: int} */
    private function improvementTotals(): array
    {
        $plans = $this->read->improvementRows();

        return [
            'plans' => $plans->count(),
            'in_progress' => $plans->filter(fn (array $plan): bool => in_array($plan['status'], ['En curso', 'En Progreso'], true))->count(),
        ];
    }

    /**
     * Avisos de actualización normativa: versiones no verificadas y pendientes de prioridad alta.
     *
     * @param  Collection<string, array<string, mixed>>  $catalog
     * @return Collection<int, array<string, string>>
     */
    private function notices(Collection $catalog): Collection
    {
        $versions = $catalog
            ->filter(fn (array $marco): bool => $marco['verificacion'] !== 'verificado')
            ->map(fn (array $marco): array => [
                'title' => $marco['label'].' — '.$marco['edicion'],
                'detail' => $marco['notas'] ?? 'Versión normativa sin verificar contra el documento oficial.',
                'tone' => 'warning',
            ])->values();

        $pendings = $this->frameworks->pendientes()
            ->where('estado', '!=', 'resuelto')
            ->where('prioridad', 'Alta')
            ->take(4)
            ->map(fn (object $row): array => [
                'title' => $row->elemento,
                'detail' => $row->documento_requerido ?? $row->accion,
                'tone' => 'danger',
            ])->values();

        return $versions->concat($pendings)->values();
    }

    /** @return Collection<int, object> */
    private function recentMeasurements(): Collection
    {
        if (! $this->frameworks->ready()) {
            return collect();
        }

        try {
            return DB::table('calidad.medicion_indicador as med')
                ->join('calidad.indicador as i', 'i.id_indicador', '=', 'med.id_indicador')
                ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'med.id_periodo')
                ->orderByDesc('med.registrado_en')->orderByDesc('med.id_medicion')
                ->limit(8)
                ->select(['i.id_indicador', 'i.codigo', 'i.nombre', 'i.unidad_medida', 'p.codigo as periodo', 'med.cohorte', 'med.valor', 'med.estado_calidad', 'med.registrado_en'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }
}
