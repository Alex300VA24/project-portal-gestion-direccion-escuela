<?php

namespace App\Modules\SeguimientoEstudiante\Services\Sat;

use App\Models\User;
use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ContinuidadService
{
    public const REGISTROS = 'seguimiento_estudiante.continuidad_registro';

    public function __construct(
        private readonly MatriculasParaRecepcion $matriculas,
        private readonly ExpedienteLongitudinalService $longitudinal,
    ) {}

    public function registrar(
        int $escuela,
        int $periodo,
        int $estudiante,
        bool $fuenteCompleta,
        bool $sinCausaOficial,
        ?string $causaOficial,
        string $observadoEn,
        string $fuente = 'GestionMatriculas',
        ?User $actor = null,
    ): object {
        $fecha = CarbonImmutable::parse($observadoEn, 'America/Lima');

        return DB::transaction(function () use (
            $escuela, $periodo, $estudiante, $fuenteCompleta, $sinCausaOficial, $causaOficial, $fecha, $fuente, $actor,
        ): object {
            $this->longitudinal->exigirAbierto($estudiante);
            $actual = DB::table(self::REGISTROS)->where(['id_estudiante' => $estudiante, 'id_periodo' => $periodo])->lockForUpdate()->first();

            if ($actual !== null && CarbonImmutable::parse($actual->observado_en)->gt($fecha)) {
                throw ValidationException::withMessages([
                    'observado_en' => 'La observación de continuidad es anterior al último registro vigente.',
                ]);
            }

            $matriculado = $this->matriculas->estaMatriculadoEnPeriodo($escuela, $periodo, $estudiante);
            $estado = match (true) {
                $matriculado => 'MATRICULADO',
                ! $fuenteCompleta => 'POR_VERIFICAR',
                ! $sinCausaOficial => 'CAUSA_OFICIAL',
                default => 'NO_MATRICULADO',
            };

            $payload = compact('estado', 'fuenteCompleta', 'sinCausaOficial', 'causaOficial', 'fuente');
            $huella = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

            if ($actual !== null && $actual->huella === $huella && $actual->estado === $estado) {
                return $actual;
            }

            $valores = [
                'estado' => $estado,
                'fuente_completa' => $fuenteCompleta,
                'sin_causa_oficial' => $sinCausaOficial,
                'causa_oficial' => $causaOficial,
                'observado_en' => $fecha->toIso8601String(),
                'fuente' => $fuente,
                'huella' => $huella,
                'registrado_por' => $actor?->id,
                'registrado_en' => now(),
            ];

            if ($actual === null) {
                DB::table(self::REGISTROS)->insert(['id_estudiante' => $estudiante, 'id_periodo' => $periodo, 'version' => 1] + $valores);
            } else {
                DB::table(self::REGISTROS)->where('id', $actual->id)->update(['version' => (int) $actual->version + 1] + $valores);
            }

            $claveCaso = 'CONT-'.$periodo;
            $caso = DB::table(ExpedienteLongitudinalService::CASOS)
                ->where(['id_estudiante' => $estudiante, 'clave' => $claveCaso])
                ->lockForUpdate()->first();

            if ($estado === 'NO_MATRICULADO') {
                $detalleCaso = json_encode(['fuente' => $fuente, 'huella' => $huella], JSON_THROW_ON_ERROR);
                if ($caso === null) {
                    DB::table(ExpedienteLongitudinalService::CASOS)->insert([
                        'clave' => $claveCaso,
                        'id_estudiante' => $estudiante,
                        'id_escuela' => $escuela,
                        'id_periodo' => $periodo,
                        'origen' => 'CONTINUIDAD',
                        'tipo' => 'Tutoria',
                        'estado' => 'Pendiente de canalización',
                        'detalle' => $detalleCaso,
                    ]);
                } elseif ($caso->estado !== 'Cerrado') {
                    DB::table(ExpedienteLongitudinalService::CASOS)->where('id', $caso->id)->update([
                        'estado' => $caso->estado === 'Monitoreado' ? 'Revisión requerida' : $caso->estado,
                        'detalle' => $detalleCaso,
                        'actualizado_en' => now(),
                    ]);
                }

                $this->longitudinal->registrarEvento($estudiante, "continuidad|{$periodo}|{$huella}", [
                    'estado' => $estado, 'caso' => $claveCaso,
                ]);
            } elseif ($caso !== null && $caso->estado !== 'Cerrado') {
                DB::table(ExpedienteLongitudinalService::CASOS)->where('id', $caso->id)->update([
                    'estado' => in_array($estado, ['MATRICULADO', 'CAUSA_OFICIAL'], true) ? 'Monitoreado' : 'Revisión requerida',
                    'actualizado_en' => now(),
                ]);
            }

            return DB::table(self::REGISTROS)->where(['id_estudiante' => $estudiante, 'id_periodo' => $periodo])->first();
        });
    }
}
