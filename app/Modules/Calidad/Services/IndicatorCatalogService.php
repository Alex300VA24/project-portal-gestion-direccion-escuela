<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Listado y ficha de indicadores por marco de origen, con su último resultado del periodo. */
final class IndicatorCatalogService
{
    public function __construct(
        private readonly FrameworkService $frameworks,
        private readonly RequirementMapService $requirements,
        private readonly IndicatorEngine $engine,
    ) {}

    /**
     * Indicadores de un marco (UNT, EXTRA o SINEACE oficial) con resultado del periodo.
     *
     * @param  array{q?: ?string, proceso?: ?string, frecuencia?: ?string, formula?: ?string, dato?: ?string, meta?: ?string, estado_dato?: ?string, cohorte?: ?string}  $filters
     * @return array{rows: Collection<int, array<string, mixed>>, options: array<string, mixed>}
     */
    public function indicators(string $clave, ?int $periodId, array $filters = []): array
    {
        $all = $this->indicatorRows($clave, $periodId);

        return [
            'rows' => $this->filterIndicators($all, $filters)->values(),
            'options' => [
                'procesos' => $all->whereNotNull('process_code')->unique('process_code')->mapWithKeys(fn (array $row): array => [$row['process_code'] => $row['process_name']])->all(),
                'frecuencias' => $all->pluck('frequency')->filter()->unique()->sort()->values()->all(),
            ],
            'total' => $all->count(),
        ];
    }

    /**
     * Pestañas ICACIT / SINEACE: requisitos (no indicadores) y, aparte, los indicadores UNT/propuestos
     * que se reutilizan como apoyo con su origen y tipo de relación.
     *
     * @param  array{q?: ?string, estado?: ?string, tipo?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function requirementsTab(string $clave, ?int $periodId, array $filters = []): array
    {
        $nodes = $this->requirements->nodes($clave, $periodId, $filters);
        $official = $this->indicatorRows($clave, $periodId);

        return [
            'nodes' => $nodes,
            'tree' => $this->requirements->tree($nodes),
            'stats' => $this->requirements->stats($this->requirements->nodes($clave, $periodId)),
            'official_indicators' => $official,
            'supporting' => $this->supportingIndicators($clave),
        ];
    }

    /** @return array<string, mixed>|null */
    public function detail(int $id, ?int $periodId): ?array
    {
        try {
            $row = DB::table('calidad.indicador as i')
                ->leftJoin('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')
                ->leftJoin('calidad.version_marco as v', 'v.id_version', '=', 'i.id_version_marco')
                ->leftJoin('calidad.proceso as p', 'p.id_proceso', '=', 'i.id_proceso')
                ->where('i.id_indicador', $id)
                ->selectRaw("COALESCE(m.clave, 'UNT') AS marco, COALESCE(m.nombre, 'Calidad UNT') AS marco_nombre")
                ->addSelect(['i.*', 'v.edicion', 'v.norma', 'v.estado_verificacion as version_estado', 'p.codigo as proceso_codigo', 'p.nombre as proceso_nombre', 'p.id_proceso as proceso_id'])
                ->first();
        } catch (Throwable) {
            return null;
        }

        if ($row === null) {
            return null;
        }

        $current = $this->indicatorRows($row->marco, $periodId)->firstWhere('id', $id);

        return [
            'indicator' => $row,
            'current' => $current,
            'versions' => $this->query('calidad.indicador_version', 'id_indicador', $id, 'version', true),
            'variables' => $this->query('calidad.indicador_variable', 'id_indicador', $id, 'rol'),
            'measurements' => $this->measurements($id),
            'links' => $this->links($id, $periodId),
            'evidences' => $this->measurementEvidences($id),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function indicatorRows(string $clave, ?int $periodId): Collection
    {
        if (! $this->frameworks->ready()) {
            return collect();
        }

        try {
            $rows = DB::select(<<<'SQL'
                SELECT i.id_indicador, i.codigo, i.nombre, i.tipo, i.unidad_medida, i.frecuencia, i.estado_validacion,
                       i.tipo_calculo, i.meta_referencia, i.meta_operador, i.meta_fuente, i.usa_cohorte, i.fuente_datos,
                       i.responsable_rol, i.fuente_documento, COALESCE(m.clave, 'UNT') AS marco, p.codigo AS proceso_codigo, p.nombre AS proceso_nombre,
                       (SELECT count(*) FROM calidad.medicion_indicador x
                          WHERE x.id_indicador = i.id_indicador AND x.id_periodo = ?) AS n_mediciones,
                       med.valor, med.estado_calidad, med.cohorte, med.numerador, med.denominador, med.registrado_en,
                       mi.valor_meta AS meta_periodo, mi.umbral_minimo,
                       (SELECT count(*) FROM calidad.requisito_indicador ri
                          WHERE ri.id_indicador = i.id_indicador AND ri.estado_revision <> 'rechazada') AS n_vinculos
                FROM calidad.indicador i
                LEFT JOIN calidad.marco_calidad m ON m.id_marco = i.id_marco_origen
                LEFT JOIN calidad.proceso p ON p.id_proceso = i.id_proceso
                LEFT JOIN LATERAL (
                    SELECT x.* FROM calidad.medicion_indicador x
                    WHERE x.id_indicador = i.id_indicador AND x.id_periodo = ?
                    ORDER BY x.registrado_en DESC, x.id_medicion DESC LIMIT 1
                ) med ON true
                LEFT JOIN calidad.meta_indicador mi ON mi.id_indicador = i.id_indicador AND mi.id_periodo = ?
                WHERE COALESCE(m.clave, 'UNT') = ?
                ORDER BY p.orden NULLS LAST, i.codigo
                SQL, [$periodId, $periodId, $periodId, $clave]);
        } catch (Throwable) {
            return collect();
        }

        return collect($rows)->map(function (object $row): array {
            $value = $row->valor === null ? null : (float) $row->valor;
            $target = $row->meta_periodo !== null ? (float) $row->meta_periodo : ($row->meta_referencia === null ? null : (float) $row->meta_referencia);
            $operator = $row->meta_periodo !== null ? ($row->meta_operador ?? '>=') : $row->meta_operador;
            $threshold = $row->umbral_minimo === null ? null : (float) $row->umbral_minimo;

            return [
                'id' => (int) $row->id_indicador,
                'code' => $row->codigo,
                'name' => $row->nombre,
                'type' => $row->tipo,
                'marco' => $row->marco,
                'unit' => $row->unidad_medida,
                'frequency' => $row->frecuencia,
                'validation' => $row->estado_validacion,
                'calculation' => $row->tipo_calculo,
                'uses_cohort' => (bool) $row->usa_cohorte,
                'data_source' => $row->fuente_datos,
                'responsible_role' => $row->responsable_rol,
                'document_source' => $row->fuente_documento,
                'process_code' => $row->proceso_codigo,
                'process_name' => $row->proceso_nombre,
                'measurements' => (int) $row->n_mediciones,
                'value' => $value,
                'data_state' => $row->n_mediciones > 0 ? $row->estado_calidad : null,
                'cohort' => $row->cohorte,
                'numerator' => $row->numerador === null ? null : (float) $row->numerador,
                'denominator' => $row->denominador === null ? null : (float) $row->denominador,
                'measured_at' => $row->registrado_en,
                'target' => $target,
                'target_operator' => $operator,
                'target_source' => $row->meta_periodo !== null ? 'Meta del periodo' : $row->meta_fuente,
                'target_state' => $this->engine->compareWithTarget($value, $target, $operator, $threshold),
                'links' => (int) $row->n_vinculos,
            ];
        });
    }

    /**
     * Indicadores UNT/propuestos usados como apoyo de un marco de acreditación.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function supportingIndicators(string $clave): Collection
    {
        if (! $this->frameworks->ready()) {
            return collect();
        }

        try {
            return DB::table('calidad.requisito_indicador as ri')
                ->join('calidad.requisito as r', 'r.id_requisito', '=', 'ri.id_requisito')
                ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
                ->join('calidad.marco_calidad as mv', 'mv.id_marco', '=', 'v.id_marco')
                ->join('calidad.indicador as i', 'i.id_indicador', '=', 'ri.id_indicador')
                ->join('calidad.marco_calidad as mi', 'mi.id_marco', '=', 'i.id_marco_origen')
                ->where('mv.clave', $clave)
                ->where('ri.estado_revision', '<>', 'rechazada')
                ->orderBy('mi.id_marco')->orderBy('i.codigo')->orderBy('r.orden')
                ->select(['i.id_indicador', 'i.codigo', 'i.nombre', 'i.estado_validacion', 'mi.clave as origen', 'r.codigo as requisito', 'ri.relacion', 'ri.estado_revision'])
                ->get()
                ->groupBy('id_indicador')
                ->map(fn (Collection $group): array => [
                    'id' => (int) $group->first()->id_indicador,
                    'code' => $group->first()->codigo,
                    'name' => $group->first()->nombre,
                    'validation' => $group->first()->estado_validacion,
                    'origin' => $group->first()->origen,
                    'requirements' => $group->map(fn (object $row): array => ['code' => $row->requisito, 'relation' => $row->relacion, 'review' => $row->estado_revision])->values()->all(),
                ])
                ->values();
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function filterIndicators(Collection $rows, array $filters): Collection
    {
        $needle = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        return $rows
            ->when($needle !== '', fn (Collection $items) => $items->filter(fn (array $row): bool => str_contains(mb_strtolower($row['code'].' '.$row['name'].' '.$row['process_code'].' '.$row['process_name']), $needle)))
            ->when(! empty($filters['proceso']), fn (Collection $items) => $items->where('process_code', $filters['proceso']))
            ->when(! empty($filters['frecuencia']), fn (Collection $items) => $items->where('frequency', $filters['frecuencia']))
            ->when(($filters['formula'] ?? null) === 'verificada', fn (Collection $items) => $items->where('validation', 'verificado'))
            ->when(($filters['formula'] ?? null) === 'pendiente', fn (Collection $items) => $items->where('validation', '!=', 'verificado'))
            ->when(($filters['dato'] ?? null) === 'con_dato', fn (Collection $items) => $items->whereNotNull('value'))
            ->when(($filters['dato'] ?? null) === 'sin_dato', fn (Collection $items) => $items->whereNull('value'))
            ->when(($filters['meta'] ?? null) === 'con_meta', fn (Collection $items) => $items->whereNotNull('target'))
            ->when(($filters['meta'] ?? null) === 'sin_meta', fn (Collection $items) => $items->whereNull('target'))
            ->when(! empty($filters['estado_dato']), fn (Collection $items) => $items->where('data_state', $filters['estado_dato']))
            ->when(($filters['cohorte'] ?? null) === 'si', fn (Collection $items) => $items->where('uses_cohort', true));
    }

    /** @return Collection<int, object> */
    private function query(string $table, string $column, int $id, string $order, bool $desc = false): Collection
    {
        try {
            return DB::table($table)->where($column, $id)->orderBy($order, $desc ? 'desc' : 'asc')->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function measurements(int $id): Collection
    {
        try {
            return DB::table('calidad.medicion_indicador as med')
                ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'med.id_periodo')
                ->leftJoin('public.users as u', 'u.id', '=', 'med.id_user_registro')
                ->leftJoin('calidad.indicador_version as v', 'v.id_indicador_version', '=', 'med.id_indicador_version')
                ->where('med.id_indicador', $id)
                ->orderByDesc('p.fecha_inicio')->orderByDesc('med.registrado_en')
                ->select(['med.id_medicion', 'med.cohorte', 'med.numerador', 'med.denominador', 'med.valor', 'med.estado_calidad', 'med.origen_datos', 'med.observacion', 'med.registrado_en', 'p.codigo as periodo', 'u.name as registrado_por', 'v.version as version_calculo'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function links(int $id, ?int $periodId): Collection
    {
        try {
            return DB::table('calidad.requisito_indicador as ri')
                ->join('calidad.requisito as r', 'r.id_requisito', '=', 'ri.id_requisito')
                ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
                ->where('ri.id_indicador', $id)
                ->orderBy('m.id_marco')->orderBy('r.orden')
                ->select(['ri.id_vinculo', 'ri.relacion', 'ri.justificacion', 'ri.fuente', 'ri.estado_revision', 'r.id_requisito', 'r.codigo', 'r.nombre', 'm.clave as marco'])
                ->selectRaw('(SELECT ev.estado FROM calidad.evaluacion_requisito ev WHERE ev.id_requisito = r.id_requisito AND ev.id_periodo = ? ORDER BY ev.evaluado_en DESC, ev.id_evaluacion DESC LIMIT 1) AS evaluacion', [$periodId])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function measurementEvidences(int $id): Collection
    {
        try {
            return DB::table('calidad.medicion_indicador as med')
                ->join('calidad.evidencia_acreditacion as e', 'e.id_evidencia_acred', '=', 'med.id_evidencia_acred')
                ->where('med.id_indicador', $id)
                ->select(['e.id_evidencia_acred', 'e.titulo', 'e.estado_validacion', 'e.tipo_fuente'])
                ->distinct()
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }
}
