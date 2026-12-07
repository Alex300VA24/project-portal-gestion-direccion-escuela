<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Mapa de alineamiento de requisitos (ICACIT, SINEACE): cada nodo expone cuántos indicadores,
 * mediciones y evidencias lo sustentan y su evaluación humana. Un número nunca equivale a "cumple".
 */
final class RequirementMapService
{
    public function __construct(private readonly FrameworkService $frameworks) {}

    /**
     * @param  array{estado?: ?string, q?: ?string, tipo?: ?string}  $filters
     * @return Collection<int, array<string, mixed>> nodos planos con `parent_id`
     */
    public function nodes(string $clave, ?int $periodId, array $filters = []): Collection
    {
        $marco = $this->frameworks->marco($clave);

        if ($marco === null || $marco['version_id'] === null) {
            return collect();
        }

        try {
            $rows = DB::select(<<<'SQL'
                SELECT r.id_requisito, r.id_padre, r.codigo, r.codigo_oficial, r.tipo, r.nombre, r.texto,
                       r.evidencia_sugerida, r.cobertura_estimada, r.estado_verificacion, r.fuente, r.orden,
                  (SELECT count(*) FROM calidad.requisito_indicador ri
                     WHERE ri.id_requisito = r.id_requisito AND ri.estado_revision <> 'rechazada') AS n_vinculos,
                  (SELECT count(*) FROM calidad.requisito_indicador ri
                     WHERE ri.id_requisito = r.id_requisito AND ri.estado_revision = 'aprobada') AS n_vinculos_aprobados,
                  (SELECT count(DISTINCT ri.id_indicador) FROM calidad.requisito_indicador ri
                     JOIN calidad.medicion_indicador med ON med.id_indicador = ri.id_indicador
                      AND med.id_periodo = ? AND med.valor IS NOT NULL
                     WHERE ri.id_requisito = r.id_requisito AND ri.estado_revision <> 'rechazada') AS n_medidos,
                  (SELECT count(*) FROM calidad.requisito_evidencia re
                     JOIN calidad.evidencia_acreditacion e ON e.id_evidencia_acred = re.id_evidencia_acred
                     WHERE re.id_requisito = r.id_requisito AND re.estado_revision = 'aprobada'
                       AND e.estado_validacion = 'validada'
                       AND (e.vigente_hasta IS NULL OR e.vigente_hasta >= CURRENT_DATE)) AS n_evidencias,
                  (SELECT count(*) FROM calidad.requisito_evidencia re
                     WHERE re.id_requisito = r.id_requisito) AS n_evidencias_total,
                  (SELECT ev.estado FROM calidad.evaluacion_requisito ev
                     WHERE ev.id_requisito = r.id_requisito AND ev.id_periodo = ?
                     ORDER BY ev.evaluado_en DESC, ev.id_evaluacion DESC LIMIT 1) AS evaluacion
                FROM calidad.requisito r
                WHERE r.id_version = ?
                ORDER BY r.orden, r.codigo
                SQL, [$periodId, $periodId, $marco['version_id']]);
        } catch (Throwable) {
            return collect();
        }

        $links = $this->linkChips($marco['version_id']);

        $nodes = collect($rows)->map(function (object $row) use ($links): array {
            $documents = $this->documentList($row->evidencia_sugerida);
            $node = [
                'id' => (int) $row->id_requisito,
                'parent_id' => $row->id_padre === null ? null : (int) $row->id_padre,
                'code' => $row->codigo,
                'official_code' => $row->codigo_oficial,
                'type' => $row->tipo,
                'name' => $row->nombre,
                'text' => $row->texto,
                'suggested_evidence' => $row->evidencia_sugerida,
                'documents' => $documents,
                'document_preview' => array_slice($documents, 0, 3),
                'document_more' => max(0, count($documents) - 3),
                'estimated_coverage' => $row->cobertura_estimada,
                'verification' => $row->estado_verificacion,
                'source' => $row->fuente,
                'links' => (int) $row->n_vinculos,
                'links_approved' => (int) $row->n_vinculos_aprobados,
                'measured' => (int) $row->n_medidos,
                'evidences' => (int) $row->n_evidencias,
                'evidences_total' => (int) $row->n_evidencias_total,
                'evaluation' => $row->evaluacion,
                'chips' => $links->get((int) $row->id_requisito, collect()),
            ];
            $node['state'] = $this->stateKey($node);

            return $node;
        });

        return $this->applyFilters($nodes, $filters)->values();
    }

    /** @return list<string> */
    private function documentList(?string $evidence): array
    {
        if ($evidence === null || trim($evidence) === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $item): string => trim($item, " .\t\n\r\0\x0B"),
            preg_split('/\s*;\s*/u', $evidence) ?: [],
        )));
    }

    /**
     * Raíces con sus hijos. Una raíz se conserva si coincide ella o alguno de sus hijos.
     *
     * @param  Collection<int, array<string, mixed>>  $nodes
     * @return Collection<int, array<string, mixed>>
     */
    public function tree(Collection $nodes): Collection
    {
        $byParent = $nodes->groupBy(fn (array $node): int => (int) ($node['parent_id'] ?? 0));
        $ids = $nodes->pluck('id')->all();

        return $nodes
            ->filter(fn (array $node): bool => $node['parent_id'] === null || ! in_array($node['parent_id'], $ids, true))
            ->map(fn (array $root): array => [...$root, 'children' => $byParent->get($root['id'], collect())->values()])
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    public function stats(Collection $nodes): array
    {
        $byState = $nodes->countBy('state');

        return [
            'total' => $nodes->count(),
            'by_state' => $byState->all(),
            'with_indicator' => $nodes->where('links', '>', 0)->count(),
            'with_measurement' => $nodes->where('measured', '>', 0)->count(),
            'with_evidence' => $nodes->where('evidences', '>', 0)->count(),
            'evaluated' => $nodes->filter(fn (array $node): bool => ! in_array($node['evaluation'], [null, 'sin_evaluar'], true))->count(),
            'gaps' => $nodes->filter(fn (array $node): bool => in_array($node['state'], ['sin_indicador', 'sin_medicion', 'sin_evidencia'], true))->count(),
        ];
    }

    /** @return array<string, mixed>|null */
    public function detail(int $id, ?int $periodId): ?array
    {
        try {
            $row = DB::table('calidad.requisito as r')
                ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
                ->leftJoin('calidad.requisito as p', 'p.id_requisito', '=', 'r.id_padre')
                ->where('r.id_requisito', $id)
                ->select(['r.*', 'v.edicion', 'v.norma', 'v.estado_verificacion as version_estado', 'm.clave as marco', 'm.nombre as marco_nombre', 'p.codigo as padre_codigo', 'p.nombre as padre_nombre', 'p.id_requisito as padre_id'])
                ->first();
        } catch (Throwable) {
            return null;
        }

        if ($row === null) {
            return null;
        }

        $node = $this->nodes($row->marco, $periodId)->firstWhere('id', $id);

        return [
            'requirement' => $row,
            'node' => $node,
            'children' => $this->nodes($row->marco, $periodId)->where('parent_id', $id)->values(),
            'indicators' => $this->linkedIndicators($id, $periodId),
            'evidences' => $this->linkedEvidences($id),
            'evaluations' => $this->evaluations($id),
            'improvements' => $this->improvements($id),
        ];
    }

    /**
     * Comparador transversal: indicadores (UNT y propuestos) × requisitos de ICACIT y SINEACE.
     *
     * @param  array{review?: ?string, relation?: ?string, q?: ?string}  $filters
     * @return array{columns: Collection<int, array<string, mixed>>, rows: Collection<int, array<string, mixed>>}
     */
    public function crosswalk(array $filters = []): array
    {
        $empty = ['columns' => collect(), 'rows' => collect()];

        if (! $this->frameworks->ready()) {
            return $empty;
        }

        try {
            $columns = DB::table('calidad.requisito as r')
                ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
                ->whereIn('m.clave', ['ICACIT', 'SINEACE'])
                ->whereIn('r.tipo', ['criterio', 'estandar'])
                ->orderBy('m.id_marco')->orderBy('r.orden')
                ->select(['r.id_requisito', 'r.codigo', 'r.nombre', 'm.clave as marco'])
                ->get()
                ->map(fn (object $row): array => ['id' => (int) $row->id_requisito, 'code' => $row->codigo, 'name' => $row->nombre, 'marco' => $row->marco]);

            $indicators = DB::table('calidad.indicador as i')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')
                ->whereIn('m.clave', ['UNT', 'EXTRA'])
                ->orderBy('m.id_marco')->orderBy('i.codigo')
                ->select(['i.id_indicador', 'i.codigo', 'i.nombre', 'm.clave as marco'])
                ->get();

            $links = DB::table('calidad.requisito_indicador')
                ->select(['id_requisito', 'id_indicador', 'relacion', 'estado_revision', 'fuente'])
                ->get()
                ->groupBy('id_indicador');
        } catch (Throwable) {
            return $empty;
        }

        $needle = isset($filters['q']) ? mb_strtolower(trim((string) $filters['q'])) : '';

        $rows = $indicators->map(function (object $indicator) use ($links, $filters): array {
            $cells = [];

            foreach ($links->get($indicator->id_indicador, collect()) as $link) {
                if (($filters['review'] ?? null) && $link->estado_revision !== $filters['review']) {
                    continue;
                }
                if (($filters['relation'] ?? null) && $link->relacion !== $filters['relation']) {
                    continue;
                }
                $cells[(int) $link->id_requisito] = ['relation' => $link->relacion, 'review' => $link->estado_revision, 'source' => $link->fuente];
            }

            return [
                'id' => (int) $indicator->id_indicador,
                'code' => $indicator->codigo,
                'name' => $indicator->nombre,
                'marco' => $indicator->marco,
                'cells' => $cells,
            ];
        })->filter(function (array $row) use ($needle, $filters): bool {
            if ($needle !== '' && ! str_contains(mb_strtolower($row['code'].' '.$row['name']), $needle)) {
                return false;
            }

            return ! (($filters['review'] ?? null) || ($filters['relation'] ?? null)) || $row['cells'] !== [];
        })->values();

        return ['columns' => $columns, 'rows' => $rows];
    }

    /** @return Collection<int, Collection<int, array<string, mixed>>> id_requisito => chips */
    private function linkChips(int $versionId): Collection
    {
        try {
            return DB::table('calidad.requisito_indicador as ri')
                ->join('calidad.requisito as r', 'r.id_requisito', '=', 'ri.id_requisito')
                ->join('calidad.indicador as i', 'i.id_indicador', '=', 'ri.id_indicador')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')
                ->where('r.id_version', $versionId)
                ->where('ri.estado_revision', '<>', 'rechazada')
                ->orderBy('i.codigo')
                ->select(['ri.id_requisito', 'ri.relacion', 'ri.estado_revision', 'i.id_indicador', 'i.codigo', 'm.clave as marco'])
                ->get()
                ->groupBy('id_requisito')
                ->map(fn (Collection $group): Collection => $group->map(fn (object $row): array => [
                    'id' => (int) $row->id_indicador,
                    'code' => $row->codigo,
                    'marco' => $row->marco,
                    'relation' => $row->relacion,
                    'review' => $row->estado_revision,
                ])->values());
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function linkedIndicators(int $requirementId, ?int $periodId): Collection
    {
        try {
            return DB::table('calidad.requisito_indicador as ri')
                ->join('calidad.indicador as i', 'i.id_indicador', '=', 'ri.id_indicador')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')
                ->leftJoin('calidad.medicion_indicador as med', function ($join) use ($periodId): void {
                    $join->on('med.id_indicador', '=', 'i.id_indicador')->where('med.id_periodo', $periodId);
                })
                ->where('ri.id_requisito', $requirementId)
                ->orderBy('i.codigo')
                ->select(['ri.id_vinculo', 'ri.relacion', 'ri.justificacion', 'ri.fuente as vinculo_fuente', 'ri.estado_revision', 'i.id_indicador', 'i.codigo', 'i.nombre', 'i.tipo', 'i.unidad_medida', 'm.clave as marco', 'med.valor', 'med.estado_calidad'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function linkedEvidences(int $requirementId): Collection
    {
        try {
            return DB::table('calidad.requisito_evidencia as re')
                ->join('calidad.evidencia_acreditacion as e', 'e.id_evidencia_acred', '=', 're.id_evidencia_acred')
                ->where('re.id_requisito', $requirementId)
                ->orderByDesc('re.creado_en')
                ->select(['re.id_vinculo_evidencia', 're.pertinencia', 're.justificacion', 're.estado_revision', 'e.id_evidencia_acred', 'e.titulo', 'e.tipo_fuente', 'e.estado_validacion', 'e.vigente_hasta', 'e.permiso_acceso', 'e.id_responsable'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function evaluations(int $requirementId): Collection
    {
        try {
            return DB::table('calidad.evaluacion_requisito as ev')
                ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'ev.id_periodo')
                ->leftJoin('public.users as u', 'u.id', '=', 'ev.id_evaluador')
                ->where('ev.id_requisito', $requirementId)
                ->orderByDesc('ev.evaluado_en')->orderByDesc('ev.id_evaluacion')
                ->select(['ev.id_evaluacion', 'ev.estado', 'ev.sustento', 'ev.evaluado_en', 'p.codigo as periodo', 'p.id_periodo', 'u.name as evaluador'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, object> */
    private function improvements(int $requirementId): Collection
    {
        try {
            return DB::table('calidad.plan_mejora as pm')
                ->where('pm.id_requisito', $requirementId)
                ->orderByDesc('pm.fecha_inicio')
                ->select(['pm.id_plan_mejora', 'pm.titulo', 'pm.estado', 'pm.fecha_inicio', 'pm.fecha_fin'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @param array<string, mixed> $node */
    private function stateKey(array $node): string
    {
        return match (true) {
            $node['verification'] === 'pendiente_validacion' => 'pendiente_carga',
            $node['links'] === 0 => 'sin_indicador',
            $node['measured'] === 0 => 'sin_medicion',
            $node['evidences'] === 0 => 'sin_evidencia',
            in_array($node['evaluation'], [null, 'sin_evaluar'], true) => 'sin_evaluar',
            default => 'evaluado',
        };
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $nodes
     * @param  array{estado?: ?string, q?: ?string, tipo?: ?string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters(Collection $nodes, array $filters): Collection
    {
        $needle = isset($filters['q']) ? mb_strtolower(trim((string) $filters['q'])) : '';

        return $nodes
            ->when(! empty($filters['estado']), fn (Collection $items) => $items->where('state', $filters['estado']))
            ->when(! empty($filters['tipo']), fn (Collection $items) => $items->where('type', $filters['tipo']))
            ->when($needle !== '', fn (Collection $items) => $items->filter(
                fn (array $node): bool => str_contains(mb_strtolower($node['code'].' '.$node['name'].' '.($node['text'] ?? '')), $needle),
            ));
    }
}
