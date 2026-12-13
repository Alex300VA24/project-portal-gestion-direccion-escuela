<?php

namespace App\Modules\SeguimientoEstudiante\Services\Secretaria;

use App\Modules\SeguimientoEstudiante\Jobs\ProcesarRecepcionLoteJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ColaRecepcion
{
    public const TRABAJOS = 'seguimiento_estudiante.recepcion_trabajo';

    public const ITEMS = 'seguimiento_estudiante.recepcion_trabajo_item';

    public const COLA = 'seguimiento-estudiante';

    private const LEASE_MINUTOS = 6;

    /** @param list<int> $estudiantes */
    public function encolar(int $lote, int $version, array $estudiantes): void
    {
        $unicos = collect($estudiantes)->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->sort()->values();
        if ($unicos->isEmpty()) {
            return;
        }

        $ahora = now();
        $existente = DB::table(self::TRABAJOS)->where(['id_lote' => $lote, 'version' => $version])->lockForUpdate()->first();
        $uuid = $existente?->job_uuid ?? (string) Str::uuid();

        DB::table(self::TRABAJOS)->insertOrIgnore([
            'id_lote' => $lote,
            'version' => $version,
            'estado' => 'Pendiente',
            'job_uuid' => $uuid,
            'reservado_hasta' => $ahora->copy()->addMinutes(self::LEASE_MINUTOS),
            'despachado_en' => $ahora,
            'actualizado_en' => $ahora,
        ]);

        foreach ($unicos->chunk(200) as $grupo) {
            $filas = [];
            foreach ($grupo as $idEstudiante) {
                $filas[] = [
                    'id_lote' => $lote,
                    'version' => $version,
                    'id_estudiante' => $idEstudiante,
                    'estado' => 'Pendiente',
                    'intentos' => 0,
                    'actualizado_en' => $ahora,
                ];
            }
            DB::table(self::ITEMS)->insertOrIgnore($filas);
        }

        $this->despacharSiNoExiste($lote, $version, $uuid);
    }

    /**
     * Crea o versiona un lote interno durable para cambios directos en Gestión de Matrículas (sin CSV)
     * y reutiliza exactamente la misma cola y recuperación ante caídas.
     *
     * @param  list<int>  $estudiantes
     * @return ?array{id_lote:int,version:int}
     */
    public function encolarDirecto(int $escuela, int $periodo, array $estudiantes, string $origen, string $referencia): ?array
    {
        $unicos = collect($estudiantes)->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->sort()->values()->all();
        if ($unicos === []) {
            return null;
        }

        return DB::transaction(function () use ($escuela, $periodo, $unicos, $origen, $referencia): array {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["ses-directo-{$escuela}-{$periodo}"]);

            $clave = [
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'tipo' => 'matriculas_directo',
                'referencia' => mb_substr($referencia, 0, 150),
            ];
            DB::table('seguimiento_estudiante.recepcion_lote')->insertOrIgnore($clave);
            $idLote = (int) DB::table('seguimiento_estudiante.recepcion_lote')->where($clave)->lockForUpdate()->value('id_lote');

            $ultima = (int) (DB::table('seguimiento_estudiante.recepcion_revision')
                ->where('id_lote', $idLote)
                ->orderByDesc('version')
                ->value('version') ?? 0);
            $version = $ultima + 1;

            $payload = json_encode([
                'origen' => $origen,
                'referencia' => $referencia,
                'estudiantes' => $unicos,
            ], JSON_THROW_ON_ERROR);
            $sha = hash('sha256', $payload);
            $ahora = now('America/Lima');

            DB::table('seguimiento_estudiante.recepcion_revision')->insert([
                'id_lote' => $idLote,
                'version' => $version,
                'id_usuario' => null,
                'fecha_corte' => $ahora->toDateString(),
                'sha256' => $sha,
                'sha256_validacion' => $sha,
                'confirmado_por' => null,
                'confirmado_en' => $ahora->toIso8601String(),
                'aplicado_en' => $ahora->toIso8601String(),
                'resultado' => $payload,
            ]);

            $this->encolar($idLote, $version, $unicos);

            return ['id_lote' => $idLote, 'version' => $version];
        }, 3);
    }

    /**
     * Registra una tanda recuperable de evaluación automática de continuidad por escuela, período y corte.
     *
     * @param  list<int>  $estudiantes
     * @param  array<string, mixed>  $padron
     * @return ?array{id_lote:int,version:int}
     */
    public function encolarContinuidad(int $escuela, int $periodo, string $corte, array $estudiantes, array $padron, ?int $actorId = null): ?array
    {
        $unicos = collect($estudiantes)->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->sort()->values()->all();
        if ($unicos === []) {
            return null;
        }

        return DB::transaction(function () use ($escuela, $periodo, $corte, $unicos, $padron, $actorId): array {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["ses-cont-{$escuela}-{$periodo}"]);

            $clave = [
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'tipo' => 'continuidad',
                'referencia' => 'CONTINUIDAD-'.$corte,
            ];
            DB::table('seguimiento_estudiante.recepcion_lote')->insertOrIgnore($clave);
            $idLote = (int) DB::table('seguimiento_estudiante.recepcion_lote')->where($clave)->lockForUpdate()->value('id_lote');

            $ultima = (int) (DB::table('seguimiento_estudiante.recepcion_revision')
                ->where('id_lote', $idLote)
                ->orderByDesc('version')
                ->value('version') ?? 0);
            $version = $ultima + 1;

            $payload = json_encode([
                'corte' => $corte,
                'padron' => $padron,
                'estudiantes' => $unicos,
            ], JSON_THROW_ON_ERROR);
            $sha = hash('sha256', $payload);
            $ahora = now('America/Lima');

            DB::table('seguimiento_estudiante.recepcion_revision')->insert([
                'id_lote' => $idLote,
                'version' => $version,
                'id_usuario' => $actorId,
                'fecha_corte' => $corte,
                'sha256' => $sha,
                'sha256_validacion' => $sha,
                'confirmado_por' => $actorId,
                'confirmado_en' => $ahora->toIso8601String(),
                'aplicado_en' => $ahora->toIso8601String(),
                'resultado' => $payload,
            ]);

            $this->encolar($idLote, $version, $unicos);

            return ['id_lote' => $idLote, 'version' => $version];
        }, 3);
    }

    public function reintentarPendientes(int $lote, int $version): int
    {
        return DB::transaction(function () use ($lote, $version): int {
            $trabajo = DB::table(self::TRABAJOS)->where(['id_lote' => $lote, 'version' => $version])->lockForUpdate()->first();
            if ($trabajo === null) {
                return 0;
            }

            $reiniciados = DB::table(self::ITEMS)
                ->where(['id_lote' => $lote, 'version' => $version, 'estado' => 'Error'])
                ->update(['estado' => 'Pendiente', 'intentos' => 0, 'ultimo_error' => null, 'actualizado_en' => now()]);

            $pendientes = DB::table(self::ITEMS)
                ->where(['id_lote' => $lote, 'version' => $version, 'estado' => 'Pendiente'])
                ->count();

            if ($pendientes === 0) {
                return 0;
            }

            $uuid = (string) Str::uuid();
            $this->eliminarJobAnterior($trabajo->job_uuid);
            DB::table(self::TRABAJOS)->where(['id_lote' => $lote, 'version' => $version])->update([
                'estado' => 'Pendiente',
                'job_uuid' => $uuid,
                'reservado_hasta' => now()->addMinutes(self::LEASE_MINUTOS),
                'actualizado_en' => now(),
            ]);

            $this->despacharSiNoExiste($lote, $version, $uuid);

            return max($reiniciados, $pendientes);
        });
    }

    public function recuperarVencidos(): int
    {
        $ahora = now();
        $vencidos = DB::table(self::TRABAJOS)
            ->whereIn('estado', ['Pendiente', 'Procesando'])
            ->where(function ($q) use ($ahora): void {
                $q->whereNull('reservado_hasta')->orWhere('reservado_hasta', '<=', $ahora);
            })
            ->get(['id_lote', 'version', 'job_uuid']);

        $recuperados = 0;
        foreach ($vencidos as $trabajo) {
            DB::transaction(function () use ($trabajo, $ahora, &$recuperados): void {
                $fila = DB::table(self::TRABAJOS)
                    ->where(['id_lote' => $trabajo->id_lote, 'version' => $trabajo->version])
                    ->lockForUpdate()->first();
                if ($fila === null || ! in_array($fila->estado, ['Pendiente', 'Procesando'], true)) {
                    return;
                }
                if (! DB::table(self::ITEMS)->where(['id_lote' => $fila->id_lote, 'version' => $fila->version, 'estado' => 'Pendiente'])->exists()) {
                    return;
                }
                if ($this->jobActivoEnCola($fila->job_uuid)) {
                    return;
                }

                $uuid = (string) Str::uuid();
                $this->eliminarJobAnterior($fila->job_uuid);
                DB::table(self::TRABAJOS)->where(['id_lote' => $fila->id_lote, 'version' => $fila->version])->update([
                    'estado' => 'Pendiente',
                    'job_uuid' => $uuid,
                    'reservado_hasta' => $ahora->copy()->addMinutes(self::LEASE_MINUTOS),
                    'actualizado_en' => $ahora,
                ]);
                ProcesarRecepcionLoteJob::dispatch($fila->id_lote, $fila->version, $uuid)->onQueue(self::COLA);
                $recuperados++;
            });
        }

        return $recuperados;
    }

    public function estado(int $lote, int $version): ?array
    {
        $trabajo = DB::table(self::TRABAJOS)->where(['id_lote' => $lote, 'version' => $version])->first();
        if ($trabajo === null) {
            return null;
        }

        $conteos = DB::table(self::ITEMS)
            ->where(['id_lote' => $lote, 'version' => $version])
            ->selectRaw("count(*) filter (where estado = 'Pendiente') as pendientes")
            ->selectRaw("count(*) filter (where estado = 'Procesado') as procesados")
            ->selectRaw("count(*) filter (where estado = 'Error') as errores")
            ->first();

        $fallidos = DB::table(self::ITEMS.' as item')
            ->join('core.estudiante as est', 'est.id_estudiante', '=', 'item.id_estudiante')
            ->where(['item.id_lote' => $lote, 'item.version' => $version, 'item.estado' => 'Error'])
            ->orderBy('item.id_estudiante')
            ->limit(25)
            ->get(['item.id_estudiante', 'est.codigo_universitario', 'item.intentos', 'item.ultimo_error']);

        return [
            'estado' => $trabajo->estado,
            'reservado_hasta' => $trabajo->reservado_hasta,
            'pendientes' => (int) ($conteos->pendientes ?? 0),
            'procesados' => (int) ($conteos->procesados ?? 0),
            'errores' => (int) ($conteos->errores ?? 0),
            'fallidos' => $fallidos,
        ];
    }

    private function eliminarJobAnterior(?string $uuid): void
    {
        if ($uuid === null || config('queue.default') !== 'database') {
            return;
        }

        DB::table('jobs')
            ->where('queue', self::COLA)
            ->where('payload', 'like', "%{$uuid}%")
            ->delete();
    }

    private function despacharSiNoExiste(int $lote, int $version, string $uuid): void
    {
        if (! $this->jobActivoEnCola($uuid)) {
            ProcesarRecepcionLoteJob::dispatch($lote, $version, $uuid)->onQueue(self::COLA);
        }
    }

    private function jobActivoEnCola(?string $uuid): bool
    {
        if ($uuid === null || config('queue.default') !== 'database') {
            return false;
        }

        $retryAfter = (int) config('queue.connections.database.retry_after', 90);
        $corteReserva = now()->timestamp - $retryAfter;

        return DB::table('jobs')
            ->where('queue', self::COLA)
            ->where('payload', 'like', "%{$uuid}%")
            ->where(function ($q) use ($corteReserva): void {
                $q->whereNull('reserved_at')->orWhere('reserved_at', '>', $corteReserva);
            })
            ->exists();
    }
}
