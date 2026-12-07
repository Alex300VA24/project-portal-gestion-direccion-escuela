<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

final class CalidadReadService
{
    public const DOCUMENT_TYPES = ['silabo', 'institucional', 'calidad'];

    /** @return array<string, mixed> */
    public function documents(string $type = 'silabo', ?int $periodId = null, ?int $cycle = null): array
    {
        $type = in_array($type, self::DOCUMENT_TYPES, true) ? $type : 'silabo';
        $periods = $this->periods();
        $period = $periodId === null
            ? $periods->first()
            : $periods->firstWhere('id_periodo', $periodId) ?? $periods->first();

        $cycleCounts = $type === 'silabo' ? $this->syllabusCycleCounts($period?->id_periodo) : collect();
        $cycles = $cycleCounts->keys()->sort()->values();
        $activeCycle = $cycle !== null && $cycles->contains($cycle) ? $cycle : $cycles->first();

        $documents = match ($type) {
            'silabo' => $this->syllabusRows($period?->id_periodo, $activeCycle),
            'institucional' => $this->institutionalRows(),
            default => $this->evidenceRows()->map(fn (array $row): array => [
                'id' => $row['id'],
                'title' => $row['title'],
                'code' => $row['standard_code'],
                'meta' => [$row['dimension_name'], $row['period_code'], $row['file_name']],
                'status' => null,
                'url' => null,
                'date' => $row['created_at'],
                'description' => $row['description'],
            ]),
        };

        return [
            'databaseReady' => $this->databaseReady(),
            'activeType' => $type,
            'periods' => $periods,
            'activePeriod' => $period,
            'cycleCounts' => $cycleCounts,
            'activeCycle' => $activeCycle,
            'documents' => $documents,
        ];
    }

    /** @return Collection<int, int> ciclo => cantidad */
    private function syllabusCycleCounts(?int $periodId): Collection
    {
        if (! $this->databaseReady() || $periodId === null) {
            return collect();
        }

        try {
            return DB::table('cotecu.silabos as s')
                ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
                ->where('s.id_periodo', $periodId)
                ->whereNotNull('cp.ciclo')
                ->selectRaw('cp.ciclo AS ciclo, COUNT(*) AS total')
                ->groupBy('cp.ciclo')
                ->orderBy('cp.ciclo')
                ->pluck('total', 'ciclo')
                ->map(fn ($total): int => (int) $total)
                ->mapWithKeys(fn (int $total, $ciclo): array => [(int) $ciclo => $total]);
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, array<string, mixed>> */
    private function syllabusRows(?int $periodId, ?int $cycle): Collection
    {
        if (! $this->databaseReady() || $periodId === null || $cycle === null) {
            return collect();
        }

        try {
            return DB::table('cotecu.silabos as s')
                ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
                ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
                ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 's.id_periodo')
                ->where('s.id_periodo', $periodId)
                ->where('cp.ciclo', $cycle)
                ->select(['s.id', 's.version', 's.archivo_url', 's.estado', 's.updated_at', 'c.codigo as course_code', 'c.nombre as course_name', 'pa.codigo as period_code'])
                ->orderBy('c.nombre')
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id,
                    'title' => $row->course_name,
                    'code' => $row->course_code,
                    'meta' => [$row->period_code.' · '.$cycle.'.º ciclo', 'Versión '.$row->version],
                    'status' => $row->estado,
                    'url' => $this->safeUrl($row->archivo_url),
                    'date' => $row->updated_at,
                    'description' => null,
                ]);
        } catch (Throwable) {
            return collect();
        }
    }

    /** Archivos del módulo Calidad que no están vinculados como evidencia de acreditación. @return Collection<int, array<string, mixed>> */
    private function institutionalRows(): Collection
    {
        if (! $this->databaseReady()) {
            return collect();
        }

        try {
            return DB::table('comun.archivo as a')
                ->join('seguridad.modulo_sistema as m', 'm.id_modulo', '=', 'a.id_modulo')
                ->where('m.codigo', 'calidad')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('calidad.evidencia as e')->whereColumn('e.id_archivo', 'a.id_archivo'))
                ->select(['a.id_archivo', 'a.nombre_original', 'a.tipo_mime', 'a.tamano_bytes', 'a.subido_en'])
                ->orderByDesc('a.subido_en')
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id_archivo,
                    'title' => $row->nombre_original,
                    'code' => null,
                    'meta' => [$row->tipo_mime, number_format(((int) $row->tamano_bytes) / 1024, 0).' KB'],
                    'status' => null,
                    'url' => null,
                    'date' => $row->subido_en,
                    'description' => null,
                ]);
        } catch (Throwable) {
            return collect();
        }
    }

    private function safeUrl(?string $url): ?string
    {
        return $url !== null && preg_match('~^https?://~i', $url) === 1 ? $url : null;
    }

    /** Periodo pedido o, si no existe, el más reciente. */
    public function period(?int $periodId): ?object
    {
        $periods = $this->periods();

        return $periodId === null ? $periods->first() : ($periods->firstWhere('id_periodo', $periodId) ?? $periods->first());
    }

    /** @return Collection<int, object> */
    public function periods(): Collection
    {
        if (! $this->databaseReady()) {
            return collect();
        }

        try {
            return DB::table('core.periodo_academico')
                ->select('id_periodo', 'codigo', 'anio', 'tipo', 'fecha_inicio', 'fecha_fin', 'estado')
                ->orderByDesc('fecha_inicio')
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, array<string, mixed>> */
    public function evidenceRows(): Collection
    {
        if (! $this->databaseReady()) {
            return collect();
        }

        try {
            return DB::table('calidad.evidencia as e')
                ->join('calidad.estandar as s', 's.id_estandar', '=', 'e.id_estandar')
                ->join('calidad.dimension_acreditacion as d', 'd.id_dimension', '=', 's.id_dimension')
                ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 'e.id_periodo')
                ->join('comun.archivo as a', 'a.id_archivo', '=', 'e.id_archivo')
                ->select([
                    'e.id_evidencia', 'e.titulo', 'e.descripcion', 'e.registrado_en',
                    's.codigo as standard_code', 's.nombre as standard_name',
                    'd.codigo as dimension_code', 'd.nombre as dimension_name',
                    'pa.codigo as period_code', 'a.nombre_original', 'a.ruta_almacenamiento',
                    'a.tipo_mime', 'a.tamano_bytes',
                ])
                ->orderByDesc('e.registrado_en')
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id_evidencia,
                    'title' => $row->titulo,
                    'description' => $row->descripcion,
                    'standard_code' => $row->standard_code,
                    'standard_name' => $row->standard_name,
                    'dimension_code' => $row->dimension_code,
                    'dimension_name' => $row->dimension_name,
                    'period_code' => $row->period_code,
                    'file_name' => $row->nombre_original,
                    'path' => $row->ruta_almacenamiento,
                    'mime' => $row->tipo_mime,
                    'size' => (int) $row->tamano_bytes,
                    'created_at' => $row->registrado_en,
                ]);
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, array<string, mixed>> */
    public function improvementRows(): Collection
    {
        if (! $this->databaseReady()) {
            return collect();
        }

        try {
            return DB::table('calidad.plan_mejora as pm')
                ->leftJoin('calidad.indicador as i', 'i.id_indicador', '=', 'pm.id_indicador')
                ->leftJoin('calidad.estandar as s', 's.id_estandar', '=', 'pm.id_estandar')
                ->leftJoin('calidad.requisito as rq', 'rq.id_requisito', '=', 'pm.id_requisito')
                ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 'pm.id_periodo')
                ->leftJoin('calidad.accion_mejora as ac', 'ac.id_plan_mejora', '=', 'pm.id_plan_mejora')
                ->select([
                    'pm.id_plan_mejora', 'pm.titulo', 'pm.descripcion', 'pm.fecha_inicio',
                    'pm.fecha_fin', 'pm.estado', 'pa.codigo as period_code',
                    'i.codigo as indicator_code', 's.codigo as standard_code', 'rq.codigo as requirement_code',
                ])
                ->selectRaw('COUNT(ac.id_accion) AS action_count')
                ->selectRaw('COALESCE(AVG(ac.avance_porcentaje), 0) AS average_progress')
                ->groupBy([
                    'pm.id_plan_mejora', 'pm.titulo', 'pm.descripcion', 'pm.fecha_inicio',
                    'pm.fecha_fin', 'pm.estado', 'pa.codigo', 'i.codigo', 's.codigo', 'rq.codigo',
                ])
                ->orderByRaw("CASE WHEN pm.estado IN ('En curso', 'En Progreso') THEN 0 ELSE 1 END")
                ->orderByDesc('pm.fecha_inicio')
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id_plan_mejora,
                    'title' => $row->titulo,
                    'description' => $row->descripcion,
                    'status' => $row->estado,
                    'period_code' => $row->period_code,
                    'origin_code' => $row->indicator_code ?? $row->requirement_code ?? $row->standard_code ?? 'Sin origen',
                    'action_count' => (int) $row->action_count,
                    'progress' => round((float) $row->average_progress, 1),
                    'starts_at' => $row->fecha_inicio,
                    'ends_at' => $row->fecha_fin,
                ]);
        } catch (Throwable) {
            return collect();
        }
    }

    public function databaseReady(): bool
    {
        try {
            return DB::getDriverName() === 'pgsql'
                && DB::table('information_schema.tables')
                    ->where('table_schema', 'calidad')
                    ->where('table_name', 'proceso')
                    ->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
