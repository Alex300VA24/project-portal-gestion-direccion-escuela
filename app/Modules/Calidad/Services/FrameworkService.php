<?php

namespace App\Modules\Calidad\Services;

use App\Modules\Calidad\Support\Labels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Marcos de calidad, versiones normativas y estado de carga de cada catálogo. */
final class FrameworkService
{
    private const SCOPE_LABELS = [
        'indicadores' => 'Indicadores',
        'estandares' => 'Estándares',
        'criterios' => 'Criterios',
        'atributos' => 'Atributos del graduado',
        'evidencias' => 'Evidencias exigidas',
    ];

    /** @var Collection<string, array<string, mixed>>|null */
    private ?Collection $marcos = null;

    public function ready(): bool
    {
        try {
            return DB::getDriverName() === 'pgsql'
                && DB::table('information_schema.tables')
                    ->where('table_schema', 'calidad')
                    ->where('table_name', 'marco_calidad')
                    ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /** @return Collection<string, array<string, mixed>> clave => marco con su versión vigente */
    public function marcos(): Collection
    {
        if ($this->marcos !== null) {
            return $this->marcos;
        }

        if (! $this->ready()) {
            return $this->marcos = collect();
        }

        try {
            $rows = DB::table('calidad.marco_calidad as m')
                ->leftJoin('calidad.version_marco as v', 'v.id_marco', '=', 'm.id_marco')
                ->orderBy('m.id_marco')
                ->orderByDesc('v.id_version')
                ->select(['m.id_marco', 'm.clave', 'm.nombre', 'm.tipo', 'm.descripcion', 'v.id_version', 'v.edicion', 'v.norma', 'v.url_fuente', 'v.estado_verificacion', 'v.alcance_esperado', 'v.notas'])
                ->get();
        } catch (Throwable) {
            return $this->marcos = collect();
        }

        return $this->marcos = $rows->unique('clave')->mapWithKeys(fn (object $row): array => [
            $row->clave => [
                'id' => (int) $row->id_marco,
                'clave' => $row->clave,
                'slug' => Labels::marco($row->clave)['slug'],
                'nombre' => $row->nombre,
                'tipo' => $row->tipo,
                'descripcion' => $row->descripcion,
                'version_id' => $row->id_version === null ? null : (int) $row->id_version,
                'edicion' => $row->edicion,
                'norma' => $row->norma,
                'url' => $row->url_fuente,
                'verificacion' => $row->estado_verificacion,
                'alcance' => $row->alcance_esperado === null ? [] : (json_decode($row->alcance_esperado, true) ?: []),
                'notas' => $row->notas,
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    public function marco(string $clave): ?array
    {
        return $this->marcos()->get($clave);
    }

    /**
     * Estado de carga por marco: cuánto del alcance esperado está cargado y cuánto sigue pendiente.
     * Los totales esperados vienen de la versión normativa; nunca se inflan para parecer completos.
     *
     * @return Collection<string, array<string, mixed>>
     */
    public function catalogStatus(): Collection
    {
        return $this->marcos()->map(function (array $marco): array {
            $items = [];

            foreach ($marco['alcance'] as $scope => $expected) {
                $loaded = $this->loaded($marco, (string) $scope);
                $items[] = [
                    'label' => self::SCOPE_LABELS[$scope] ?? ucfirst((string) $scope),
                    'loaded' => $loaded,
                    'expected' => (int) $expected,
                    'verified' => $this->verified($marco, (string) $scope),
                    'complete' => $loaded >= (int) $expected,
                ];
            }

            $pending = $this->pendientes($marco['clave'])->where('estado', '!=', 'resuelto')->count();
            $complete = $items !== [] && collect($items)->every(fn (array $item): bool => $item['complete'] && $item['verified'] >= $item['expected']);

            return [
                ...$marco,
                'items' => $items,
                'pendientes' => $pending,
                'complete' => $complete && $marco['verificacion'] === 'verificado',
                'label' => Labels::marco($marco['clave'])['label'],
            ];
        });
    }

    /** @return Collection<int, object> */
    public function pendientes(?string $clave = null): Collection
    {
        if (! $this->ready()) {
            return collect();
        }

        try {
            return DB::table('calidad.pendiente_validacion as p')
                ->leftJoin('calidad.version_marco as v', 'v.id_version', '=', 'p.id_version')
                ->leftJoin('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
                ->when($clave !== null, fn ($query) => $query->where('m.clave', $clave))
                ->orderByRaw("CASE p.prioridad WHEN 'Alta' THEN 0 WHEN 'Media' THEN 1 ELSE 2 END")
                ->orderBy('p.codigo')
                ->select(['p.codigo', 'p.elemento', 'p.accion', 'p.documento_requerido', 'p.prioridad', 'p.estado', 'm.clave as marco'])
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @param array<string, mixed> $marco */
    private function loaded(array $marco, string $scope): int
    {
        try {
            return match ($scope) {
                'indicadores' => DB::table('calidad.indicador')
                    ->where('id_marco_origen', $marco['id'])
                    ->when($marco['clave'] === 'SINEACE', fn ($query) => $query->where('tipo', 'oficial'))
                    ->count(),
                default => DB::table('calidad.requisito')
                    ->where('id_version', $marco['version_id'])
                    ->where('tipo', $this->requirementType($scope))
                    ->count(),
            };
        } catch (Throwable) {
            return 0;
        }
    }

    /** Elementos cargados con validación `verificado`. @param array<string, mixed> $marco */
    private function verified(array $marco, string $scope): int
    {
        try {
            return match ($scope) {
                'indicadores' => DB::table('calidad.indicador')
                    ->where('id_marco_origen', $marco['id'])
                    ->when($marco['clave'] === 'SINEACE', fn ($query) => $query->where('tipo', 'oficial'))
                    ->where('estado_validacion', 'verificado')
                    ->count(),
                default => DB::table('calidad.requisito')
                    ->where('id_version', $marco['version_id'])
                    ->where('tipo', $this->requirementType($scope))
                    ->where('estado_verificacion', 'verificado')
                    ->count(),
            };
        } catch (Throwable) {
            return 0;
        }
    }

    private function requirementType(string $scope): string
    {
        return match ($scope) {
            'estandares' => 'estandar',
            'atributos' => 'atributo',
            'evidencias' => 'evidencia_exigida',
            default => 'criterio',
        };
    }
}
