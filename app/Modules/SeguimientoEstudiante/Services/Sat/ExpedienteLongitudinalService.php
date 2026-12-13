<?php

namespace App\Modules\SeguimientoEstudiante\Services\Sat;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ExpedienteLongitudinalService
{
    public const TABLA = 'seguimiento_estudiante.expediente_longitudinal';

    public const CASOS = 'seguimiento_estudiante.seguimiento_caso';

    public function obtenerOCrear(int $estudiante): object
    {
        DB::table(self::TABLA)->insertOrIgnore(['id_estudiante' => $estudiante]);

        return DB::table(self::TABLA)->where('id_estudiante', $estudiante)->lockForUpdate()->first();
    }

    public function exigirAbierto(int $estudiante): object
    {
        $expediente = $this->obtenerOCrear($estudiante);
        if ($expediente->ciclo !== 'ACTIVO') {
            throw ValidationException::withMessages([
                'expediente' => 'El expediente longitudinal está cerrado. Registra una rectificación autorizada antes de operar.',
            ]);
        }

        return $expediente;
    }

    public function registrarEvento(int $estudiante, string $claveEvento, array $datos = []): bool
    {
        return DB::transaction(function () use ($estudiante, $claveEvento, $datos): bool {
            $expediente = $this->exigirAbierto($estudiante);
            $eventos = json_decode($expediente->eventos, true, flags: JSON_THROW_ON_ERROR);
            foreach ($eventos as $evento) {
                if (($evento['clave'] ?? null) === $claveEvento) {
                    return false;
                }
            }

            $eventos[] = ['clave' => $claveEvento, 'fecha' => now()->toIso8601String(), 'datos' => $datos];
            DB::table(self::TABLA)->where('id', $expediente->id)->update([
                'version' => (int) $expediente->version + 1,
                'eventos' => json_encode($eventos, JSON_THROW_ON_ERROR),
                'actualizado_en' => now(),
            ]);

            return true;
        });
    }

    public function cerrar(User $actor, int $estudiante, int $revision, string $motivo, ?string $respaldo = null): void
    {
        DB::transaction(function () use ($actor, $estudiante, $revision, $motivo, $respaldo): void {
            $expediente = $this->obtenerOCrear($estudiante);
            if ($expediente->ciclo === 'CERRADO'
                && (int) $expediente->cerrado_por === (int) $actor->id
                && $expediente->motivo_cierre === $motivo
                && $expediente->respaldo_cierre === $respaldo) {
                return;
            }
            if ((int) $expediente->version !== $revision) {
                throw ValidationException::withMessages(['revision' => 'El expediente longitudinal cambió. Actualiza la vista.']);
            }
            if ($expediente->ciclo === 'CERRADO') {
                throw ValidationException::withMessages(['expediente' => 'El expediente ya se encuentra cerrado.']);
            }

            $eventos = json_decode($expediente->eventos, true, flags: JSON_THROW_ON_ERROR);
            $eventos[] = [
                'clave' => 'cierre|'.($expediente->version + 1),
                'fecha' => now()->toIso8601String(),
                'datos' => ['actor' => $actor->id, 'motivo' => $motivo, 'respaldo' => $respaldo],
            ];

            DB::table(self::TABLA)->where('id', $expediente->id)->update([
                'ciclo' => 'CERRADO',
                'version' => (int) $expediente->version + 1,
                'motivo_cierre' => $motivo,
                'respaldo_cierre' => $respaldo,
                'cerrado_por' => $actor->id,
                'cerrado_en' => now(),
                'eventos' => json_encode($eventos, JSON_THROW_ON_ERROR),
                'actualizado_en' => now(),
            ]);

            DB::table(self::CASOS)
                ->where('id_estudiante', $estudiante)
                ->where('estado', '<>', 'Cerrado')
                ->update(['estado' => 'Cerrado', 'actualizado_en' => now()]);
        });
    }

    public function rectificar(User $actor, int $estudiante, int $revision, string $motivo, string $respaldo): void
    {
        DB::transaction(function () use ($actor, $estudiante, $revision, $motivo, $respaldo): void {
            $expediente = $this->obtenerOCrear($estudiante);
            if ((int) $expediente->version !== $revision) {
                throw ValidationException::withMessages(['revision' => 'El expediente longitudinal cambió. Actualiza la vista.']);
            }
            if ($expediente->ciclo !== 'CERRADO') {
                throw ValidationException::withMessages(['expediente' => 'Solo se rectifica un expediente cerrado.']);
            }

            $eventos = json_decode($expediente->eventos, true, flags: JSON_THROW_ON_ERROR);
            $eventos[] = [
                'clave' => 'rectificacion|'.($expediente->version + 1),
                'fecha' => now()->toIso8601String(),
                'datos' => [
                    'actor' => $actor->id,
                    'motivo' => $motivo,
                    'respaldo' => $respaldo,
                    'cierre_anterior' => [
                        'motivo' => $expediente->motivo_cierre,
                        'respaldo' => $expediente->respaldo_cierre,
                        'cerrado_en' => $expediente->cerrado_en,
                    ],
                ],
            ];

            DB::table(self::TABLA)->where('id', $expediente->id)->update([
                'ciclo' => 'ACTIVO',
                'version' => (int) $expediente->version + 1,
                'eventos' => json_encode($eventos, JSON_THROW_ON_ERROR),
                'actualizado_en' => now(),
            ]);
        });
    }
}
