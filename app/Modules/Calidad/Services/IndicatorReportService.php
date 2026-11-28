<?php

namespace App\Modules\Calidad\Services;

use App\Modules\Calidad\Support\Labels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Construye informes institucionales con datos reales de indicadores y trazabilidad por marco. */
final class IndicatorReportService
{
    public const MAX_HISTORY = 6;

    public const SECTIONS = [
        'resumen' => 'Resumen ejecutivo',
        'resultados' => 'Resultados de indicadores',
        'fichas' => 'Fichas técnicas',
        'tendencia' => 'Tendencia histórica',
        'alineamiento' => 'Alineamiento con requisitos',
        'brechas' => 'Brechas y datos pendientes',
        'analisis' => 'Análisis de resultados',
        'acciones' => 'Acciones de mejora registradas',
        'conclusiones' => 'Conclusiones y recomendaciones',
        'firmas' => 'Firmas de elaboración y aprobación',
    ];

    public function __construct(
        private readonly CalidadReadService $read,
        private readonly FrameworkService $frameworks,
        private readonly IndicatorCatalogService $catalog,
        private readonly RequirementMapService $requirements,
    ) {}

    /** @return array<string, mixed> */
    public function build(string $framework, ?int $periodId, ?array $indicatorIds = null, int $historyCount = 4, array $exactPeriods = []): array
    {
        $periods = $this->historyPeriods($periodId, $historyCount, $exactPeriods);
        $period = $periods->last();
        $periodId = $period === null ? null : (int) $period->id_periodo;
        $catalog = $this->catalogFor($framework, $periodId);
        $selected = $indicatorIds === null
            ? $catalog
            : $catalog->whereIn('id', collect($indicatorIds)->map(fn ($id): int => (int) $id)->all())->values();
        $history = $this->history($selected->pluck('id'), $periods);
        $metadata = $this->metadata($selected->pluck('id'));

        $indicators = $selected->map(function (array $row) use ($history, $metadata, $periodId): array {
            $meta = $metadata->get($row['id']);
            $series = $history->get($row['id'], collect());

            return [
                ...$row,
                'objective' => $meta?->objetivo,
                'definition' => $meta?->definicion,
                'formula' => $meta?->formula_texto,
                'partial_formula' => $meta?->formula_texto_parcial,
                'history' => $series,
                'current' => $series->get($periodId, collect()),
            ];
        })->values();

        $nodes = $framework === 'UNT' ? collect() : $this->requirements->nodes($framework, $periodId);
        $improvements = $this->improvements($periodId, $indicators, $nodes);

        return [
            'framework' => $framework,
            'framework_label' => Labels::marco($framework)['label'],
            'framework_info' => $this->frameworks->catalogStatus()->get($framework),
            'period' => $period,
            'periods' => $periods,
            'catalog' => $catalog,
            'indicators' => $indicators,
            'requirements' => $nodes,
            'summary' => $this->summary($indicators),
            'improvements' => $improvements,
            'school' => 'Escuela Profesional de Ingeniería Informática',
            'database_ready' => $this->frameworks->ready(),
            'pending' => $this->frameworks->pendientes($framework)->where('estado', '!=', 'resuelto'),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function catalogFor(string $framework, ?int $periodId): Collection
    {
        if ($framework === 'UNT') {
            return $this->catalog->indicatorRows('UNT', $periodId)
                ->map(fn (array $row): array => [...$row, 'origin' => 'UNT', 'requirements' => []]);
        }

        $supporting = $this->catalog->supportingIndicators($framework)->keyBy('id');
        $idsByOrigin = $supporting->groupBy('origin')->map->pluck('id');
        $rows = collect();

        foreach (['UNT', 'EXTRA'] as $origin) {
            $ids = $idsByOrigin->get($origin, collect());
            if ($ids->isEmpty()) {
                continue;
            }

            $rows = $rows->concat(
                $this->catalog->indicatorRows($origin, $periodId)
                    ->whereIn('id', $ids)
                    ->map(function (array $row) use ($supporting, $origin): array {
                        $support = $supporting->get($row['id']);

                        return [...$row, 'origin' => $origin, 'requirements' => $support['requirements'] ?? []];
                    }),
            );
        }

        $official = $this->catalog->indicatorRows($framework, $periodId)
            ->where('type', 'oficial')
            ->where('validation', 'verificado')
            ->map(fn (array $row): array => [...$row, 'origin' => $framework, 'requirements' => []]);

        return $official->concat($rows)->unique('id')->values();
    }

    /** @return Collection<int, object> */
    private function historyPeriods(?int $periodId, int $count, array $exactPeriods): Collection
    {
        $periods = $this->read->periods();
        if ($exactPeriods !== []) {
            return $periods->whereIn('id_periodo', $exactPeriods)->sortBy([['fecha_inicio', 'asc'], ['id_periodo', 'asc']])->values();
        }

        if ($periodId === null) {
            return collect();
        }

        $current = $periods->firstWhere('id_periodo', $periodId);
        if ($current === null) {
            return collect();
        }

        return $periods
            ->sortBy([['fecha_inicio', 'desc'], ['id_periodo', 'desc']])
            ->skipUntil(fn (object $period): bool => $period->id_periodo === $current->id_periodo)
            ->take(max(1, min(self::MAX_HISTORY, $count)))
            ->reverse()
            ->values();
    }

    /** @param Collection<int, int> $indicatorIds @param Collection<int, object> $periods @return Collection<int, Collection<int, array<string, mixed>>> */
    private function history(Collection $indicatorIds, Collection $periods): Collection
    {
        if ($indicatorIds->isEmpty() || $periods->isEmpty()) {
            return collect();
        }

        return DB::table('calidad.medicion_indicador as m')
            ->leftJoin('calidad.indicador_version as v', 'v.id_indicador_version', '=', 'm.id_indicador_version')
            ->whereIn('m.id_indicador', $indicatorIds)
            ->whereIn('m.id_periodo', $periods->pluck('id_periodo'))
            ->where('m.origen_datos', '<>', 'demo_sintetico')
            ->orderBy('m.cohorte')->orderBy('m.id_medicion')
            ->get(['m.id_indicador', 'm.id_periodo', 'm.cohorte', 'm.valor', 'm.estado_calidad', 'm.numerador',
                'm.denominador', 'm.origen_datos', 'v.version'])
            ->groupBy('id_indicador')
            ->map(fn (Collection $rows): Collection => $rows->groupBy('id_periodo'));
    }

    /** @param Collection<int, int> $indicatorIds @return Collection<int, object> */
    private function metadata(Collection $indicatorIds): Collection
    {
        if ($indicatorIds->isEmpty() || ! $this->frameworks->ready()) {
            return collect();
        }

        try {
            return DB::table('calidad.indicador as i')
                ->leftJoin('calidad.indicador_version as v', 'v.id_indicador', '=', 'i.id_indicador')
                ->whereIn('i.id_indicador', $indicatorIds)
                ->orderByDesc('v.version')
                ->get(['i.id_indicador', 'i.objetivo', 'i.definicion', 'v.formula_texto', 'v.formula_texto_parcial'])
                ->unique('id_indicador')->keyBy('id_indicador');
        } catch (Throwable) {
            return collect();
        }
    }

    /** @param Collection<int, array<string, mixed>> $indicators @return array<string, int> */
    private function summary(Collection $indicators): array
    {
        $measured = $indicators->filter(fn (array $row): bool => $row['current']->whereNotNull('valor')->isNotEmpty());

        return [
            'total' => $indicators->count(),
            'measured' => $measured->count(),
            'validated' => $measured->filter(fn (array $row): bool => $row['current']->whereNotNull('valor')->where('estado_calidad', 'validado')->isNotEmpty())->count(),
            'without_data' => $indicators->count() - $measured->count(),
            'with_target' => $indicators->whereNotNull('target')->count(),
        ];
    }

    /** @param Collection<int, array<string, mixed>> $indicators @param Collection<int, array<string, mixed>> $nodes @return Collection<int, array<string, mixed>> */
    private function improvements(?int $periodId, Collection $indicators, Collection $nodes): Collection
    {
        if ($periodId === null || ($indicators->isEmpty() && $nodes->isEmpty())) {
            return collect();
        }

        return DB::table('calidad.plan_mejora as p')
            ->leftJoin('calidad.accion_mejora as a', 'a.id_plan_mejora', '=', 'p.id_plan_mejora')
            ->leftJoin('calidad.indicador as i', 'i.id_indicador', '=', 'p.id_indicador')
            ->leftJoin('calidad.requisito as r', 'r.id_requisito', '=', 'p.id_requisito')
            ->leftJoin('public.users as u', 'u.id', '=', 'a.id_user_responsable')
            ->leftJoin('public.users as responsable_plan', 'responsable_plan.id', '=', 'p.id_user_responsable')
            ->where('p.id_periodo', $periodId)
            ->where('p.titulo', 'not like', '[DEMO]%')
            ->where(fn ($query) => $query->whereIn('p.id_indicador', $indicators->pluck('id'))
                ->orWhereIn('p.id_requisito', $nodes->pluck('id')))
            ->orderBy('p.id_plan_mejora')->orderBy('a.id_accion')
            ->get(['i.codigo as indicator_code', 'r.codigo as requirement_code', 'p.titulo', 'a.descripcion',
                'a.fecha_limite', 'p.fecha_fin', 'p.estado as plan_state', 'a.estado as action_state',
                'u.name as action_owner', 'responsable_plan.name as plan_owner']);
    }
}
