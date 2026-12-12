<?php

namespace App\Modules\SeguimientoEstudiante\Services\Nivelacion;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CriteriosNivelacionService
{
    public const CONFIG = 'seguimiento_estudiante.nivelacion_configuracion';

    public const CRITERIOS = 'seguimiento_estudiante.nivelacion_criterio_diagnostico';

    public const DIMENSIONES = 'seguimiento_estudiante.dimension_brecha';

    public function configuracion(int $escuela): object
    {
        DB::table(self::CONFIG)->insertOrIgnore(['id_escuela' => $escuela]);

        return DB::table(self::CONFIG)->where('id_escuela', $escuela)->first();
    }

    public function actualizarConfiguracion(
        User $actor,
        int $escuela,
        int $anioInicio,
        ?int $periodoInicio,
        float $metaEficacia,
        int $revision,
    ): void {
        DB::transaction(function () use ($actor, $escuela, $anioInicio, $periodoInicio, $metaEficacia, $revision): void {
            DB::table(self::CONFIG)->insertOrIgnore(['id_escuela' => $escuela]);
            $actual = DB::table(self::CONFIG)->where('id_escuela', $escuela)->lockForUpdate()->first();
            throw_if($actual === null, ModelNotFoundException::class);

            if ((int) $actual->revision !== $revision) {
                throw ValidationException::withMessages(['revision' => 'La configuración de nivelación cambió. Recarga la página.']);
            }

            DB::table(self::CONFIG)->where('id', $actual->id)->update([
                'anio_inicio' => $anioInicio,
                'id_periodo_inicio' => $periodoInicio,
                'meta_eficacia_defecto' => $metaEficacia,
                'revision' => (int) $actual->revision + 1,
                'actualizado_por' => $actor->getKey(),
                'actualizado_en' => now(),
            ]);
        });
    }

    /** @param array<string, mixed> $datos */
    public function registrarCriterio(User $actor, int $escuela, int $periodo, array $datos): int
    {
        return DB::transaction(function () use ($actor, $escuela, $periodo, $datos): int {
            $dimension = DB::table(self::DIMENSIONES)->where('id_dimension', (int) $datos['id_dimension'])->first();
            throw_if($dimension === null, ModelNotFoundException::class);

            $min = (float) $datos['escala_min'];
            $max = (float) $datos['escala_max'];
            $bajo = (float) $datos['umbral_bajo'];
            $intermedio = (float) $datos['umbral_intermedio'];

            if ($max <= $min || $bajo <= $min || $bajo >= $intermedio || $intermedio > $max) {
                throw ValidationException::withMessages([
                    'umbral_bajo' => 'Los umbrales deben cumplir: escala_min < umbral_bajo < umbral_intermedio <= escala_max.',
                ]);
            }

            $estado = $datos['estado'] ?? 'Vigente';
            if (! in_array($estado, ['Borrador', 'Vigente'], true)) {
                throw ValidationException::withMessages(['estado' => 'Estado de criterio inválido.']);
            }

            if ($estado === 'Vigente' && empty($datos['referencia_aprobacion'])) {
                throw ValidationException::withMessages(['referencia_aprobacion' => 'Un criterio vigente requiere referencia de aprobación.']);
            }

            $componente = $datos['componente'] ?? 'conocimientos';
            $ultimaVersion = (int) (DB::table(self::CRITERIOS)
                ->where([
                    'id_escuela' => $escuela,
                    'id_periodo' => $periodo,
                    'id_dimension' => (int) $datos['id_dimension'],
                    'componente' => $componente,
                ])->orderByDesc('version')->lockForUpdate()->value('version') ?? 0);

            if ($estado === 'Vigente') {
                DB::table(self::CRITERIOS)
                    ->where([
                        'id_escuela' => $escuela,
                        'id_periodo' => $periodo,
                        'id_dimension' => (int) $datos['id_dimension'],
                        'componente' => $componente,
                        'estado' => 'Vigente',
                    ])
                    ->update(['estado' => 'Reemplazado']);
            }

            $payload = [
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'id_dimension' => (int) $datos['id_dimension'],
                'componente' => $componente,
                'escala_min' => $min,
                'escala_max' => $max,
                'umbral_bajo' => $bajo,
                'umbral_intermedio' => $intermedio,
                'fuente_escala' => (string) $datos['fuente_escala'],
                'referencia_aprobacion' => $datos['referencia_aprobacion'] ?? null,
                'autoridad' => $datos['autoridad'] ?? 'Dirección de Escuela',
                'simulacion' => (bool) ($datos['simulacion'] ?? false),
                'vigente_desde' => $datos['vigente_desde'] ?? null,
                'vigente_hasta' => $datos['vigente_hasta'] ?? null,
            ];
            $huella = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

            return (int) DB::table(self::CRITERIOS)->insertGetId($payload + [
                'estado' => $estado,
                'version' => $ultimaVersion + 1,
                'huella' => $huella,
                'creado_por' => $actor->getKey(),
                'aprobado_por' => $estado === 'Vigente' ? $actor->getKey() : null,
                'aprobado_en' => $estado === 'Vigente' ? now() : null,
            ]);
        });
    }

    /** @return Collection<int, object> */
    public function vigentes(int $escuela, int $periodo): Collection
    {
        return DB::table(self::CRITERIOS.' as c')
            ->join(self::DIMENSIONES.' as d', 'd.id_dimension', '=', 'c.id_dimension')
            ->where('c.id_escuela', $escuela)
            ->where('c.id_periodo', $periodo)
            ->where('c.estado', 'Vigente')
            ->orderBy('d.codigo')
            ->get(['c.*', 'd.codigo as dimension_codigo', 'd.nombre as dimension_nombre']);
    }

    public function clasificar(float $puntaje, object $criterio): string
    {
        if ($puntaje < (float) $criterio->umbral_bajo) {
            return 'BAJO';
        }
        if ($puntaje < (float) $criterio->umbral_intermedio) {
            return 'INTERMEDIO';
        }

        return 'ADECUADO';
    }
}
