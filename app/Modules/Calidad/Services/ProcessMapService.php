<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Mapa institucional de Calidad UNT: procesos, procedimientos, formatos e indicadores. */
final class ProcessMapService
{
    public function __construct(
        private readonly FrameworkService $frameworks,
        private readonly IndicatorCatalogService $indicators,
    ) {}

    /**
     * @param  array{q?: ?string, estado?: ?string, responsable?: ?string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function processes(?int $periodId, array $filters = []): Collection
    {
        if (! $this->frameworks->ready()) {
            return collect();
        }

        try {
            $rows = DB::select(<<<'SQL'
                SELECT p.id_proceso, p.id_proceso_padre, p.codigo, p.nombre, p.nivel, p.responsable_rol,
                       p.estado_verificacion, p.nota, p.fuente, p.orden,
                       u.correo_institucional, pe.nombres, pe.apellido_paterno,
                  (SELECT count(*) FROM calidad.indicador i WHERE i.id_proceso = p.id_proceso) AS n_indicadores,
                  (SELECT count(DISTINCT i.id_indicador) FROM calidad.indicador i
                     JOIN calidad.medicion_indicador med ON med.id_indicador = i.id_indicador
                      AND med.id_periodo = ? AND med.valor IS NOT NULL
                     WHERE i.id_proceso = p.id_proceso) AS n_medidos,
                  (SELECT count(*) FROM calidad.documento_proceso d
                     WHERE d.id_proceso = p.id_proceso AND d.tipo = 'procedimiento') AS n_procedimientos,
                  (SELECT count(*) FROM calidad.documento_proceso d
                     WHERE d.id_proceso = p.id_proceso AND d.tipo = 'formato') AS n_formatos,
                  (SELECT count(*) FROM calidad.requisito_indicador ri
                     JOIN calidad.indicador i ON i.id_indicador = ri.id_indicador
                     WHERE i.id_proceso = p.id_proceso AND ri.estado_revision <> 'rechazada') AS n_vinculos
                FROM calidad.proceso p
                LEFT JOIN calidad.marco_calidad m ON m.id_marco = p.id_marco
                LEFT JOIN seguridad.usuario u ON u.id_usuario = p.id_responsable
                LEFT JOIN core.persona pe ON pe.id_persona = u.id_persona
                WHERE m.clave = 'UNT' OR p.id_marco IS NULL
                ORDER BY p.nivel, p.orden, p.codigo
                SQL, [$periodId]);
        } catch (Throwable) {
            return collect();
        }

        try {
            $documents = DB::table('calidad.documento_proceso')
                ->whereNotNull('id_proceso')
                ->orderByRaw("CASE tipo WHEN 'procedimiento' THEN 0 ELSE 1 END")
                ->orderBy('codigo')
                ->get(['id_proceso', 'codigo', 'nombre', 'tipo'])
                ->groupBy('id_proceso');
        } catch (Throwable) {
            $documents = collect();
        }

        $processes = collect($rows)->map(function (object $row) use ($documents): array {
            $person = trim(($row->nombres ?? '').' '.($row->apellido_paterno ?? ''));
            $indicators = (int) $row->n_indicadores;
            $measured = (int) $row->n_medidos;
            $processDocuments = collect($documents->get($row->id_proceso, collect()))->map(fn (object $document): array => [
                'code' => $document->codigo,
                'name' => $document->nombre,
                'type' => $document->tipo,
            ])->values();

            return [
                'id' => (int) $row->id_proceso,
                'parent_id' => $row->id_proceso_padre === null ? null : (int) $row->id_proceso_padre,
                'code' => $row->codigo,
                'name' => $row->nombre,
                'level' => (int) $row->nivel,
                'responsible' => $row->responsable_rol ?? ($person !== '' ? $person : ($row->correo_institucional ?? 'Sin responsable asignado')),
                'verification' => $row->estado_verificacion,
                'note' => $row->nota,
                'source' => $row->fuente,
                'indicators' => $indicators,
                'measured' => $measured,
                'procedures' => (int) $row->n_procedimientos,
                'formats' => (int) $row->n_formatos,
                'documents' => $processDocuments,
                'document_preview' => $processDocuments->take(3),
                'document_more' => max(0, $processDocuments->count() - 3),
                'links' => (int) $row->n_vinculos,
                'state' => $measured === 0 ? 'sin_medicion' : ($measured < $indicators ? 'parcial' : 'medido'),
            ];
        });

        $needle = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        return $processes
            ->when($needle !== '', fn (Collection $items) => $items->filter(fn (array $row): bool => str_contains(mb_strtolower($row['code'].' '.$row['name'].' '.$row['responsible']), $needle)))
            ->when(! empty($filters['estado']), fn (Collection $items) => $items->where('state', $filters['estado']))
            ->when(! empty($filters['responsable']), fn (Collection $items) => $items->where('responsible', $filters['responsable']))
            ->values();
    }

    /** @return array<string, mixed>|null */
    public function detail(int $id, ?int $periodId): ?array
    {
        $process = $this->processes($periodId)->firstWhere('id', $id);

        if ($process === null) {
            return null;
        }

        try {
            $documents = DB::table('calidad.documento_proceso')->where('id_proceso', $id)->orderBy('tipo')->orderBy('codigo')->get();
            $requirements = DB::table('calidad.requisito_indicador as ri')
                ->join('calidad.indicador as i', 'i.id_indicador', '=', 'ri.id_indicador')
                ->join('calidad.requisito as r', 'r.id_requisito', '=', 'ri.id_requisito')
                ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
                ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
                ->where('i.id_proceso', $id)
                ->where('ri.estado_revision', '<>', 'rechazada')
                ->select(['r.id_requisito', 'r.codigo', 'r.nombre', 'm.clave as marco', 'ri.relacion', 'ri.estado_revision', 'i.codigo as indicador'])
                ->orderBy('m.id_marco')->orderBy('r.codigo')
                ->get();
        } catch (Throwable) {
            $documents = collect();
            $requirements = collect();
        }

        return [
            'process' => $process,
            'documents' => $documents,
            'indicators' => $this->indicators->indicatorRows('UNT', $periodId)->where('process_code', $process['code'])->values(),
            'requirements' => $requirements,
            'children' => $this->processes($periodId)->where('parent_id', $id)->values(),
        ];
    }
}
