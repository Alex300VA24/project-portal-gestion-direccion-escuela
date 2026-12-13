<?php

namespace App\Modules\SeguimientoEstudiante\Jobs;

use App\Modules\SeguimientoEstudiante\Services\RecalculoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProcesarRecepcionLoteJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public array $backoff = [30, 60];

    public function __construct(
        public readonly int $idLote,
        public readonly int $version,
        public readonly string $trabajoUuid,
    ) {}

    public function handle(RecalculoEstudianteService $recalculo, ContinuidadService $continuidad): void
    {
        $lote = DB::table('seguimiento_estudiante.recepcion_lote')
            ->where('id_lote', $this->idLote)
            ->first(['id_lote', 'id_escuela', 'id_periodo', 'tipo']);
        if ($lote === null) {
            return;
        }

        $trabajo = DB::table(ColaRecepcion::TRABAJOS)
            ->where(['id_lote' => $this->idLote, 'version' => $this->version])
            ->first(['estado']);
        if ($trabajo === null) {
            return;
        }

        DB::table(ColaRecepcion::TRABAJOS)
            ->where(['id_lote' => $this->idLote, 'version' => $this->version])
            ->update(['estado' => 'Procesando', 'reservado_hasta' => now()->addMinutes(6), 'actualizado_en' => now()]);

        $pendientes = DB::table(ColaRecepcion::ITEMS)
            ->where(['id_lote' => $this->idLote, 'version' => $this->version, 'estado' => 'Pendiente'])
            ->orderBy('id_estudiante')
            ->pluck('id_estudiante');

        foreach ($pendientes as $idEstudiante) {
            DB::transaction(function () use ($lote, $idEstudiante, $recalculo, $continuidad): void {
                DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["ses-rec-{$this->idLote}-{$idEstudiante}"]);
                $item = DB::table(ColaRecepcion::ITEMS)
                    ->where(['id_lote' => $this->idLote, 'version' => $this->version, 'id_estudiante' => $idEstudiante])
                    ->lockForUpdate()->first(['estado', 'intentos']);

                if ($item === null || $item->estado === 'Procesado') {
                    return;
                }

                try {
                    DB::transaction(function () use ($lote, $idEstudiante, $recalculo, $continuidad): void {
                        if ($lote->tipo === 'continuidad') {
                            $continuidad->procesarDeTanda(
                                (int) $lote->id_escuela,
                                (int) $lote->id_periodo,
                                (int) $idEstudiante,
                                $this->idLote,
                                $this->version,
                            );

                            return;
                        }

                        $recalculo->recalcular(
                            (int) $lote->id_escuela,
                            (int) $lote->id_periodo,
                            (int) $idEstudiante,
                            $this->idLote,
                            $this->version,
                        );
                    });

                    DB::table(ColaRecepcion::ITEMS)
                        ->where(['id_lote' => $this->idLote, 'version' => $this->version, 'id_estudiante' => $idEstudiante])
                        ->update([
                            'estado' => 'Procesado',
                            'intentos' => (int) $item->intentos + 1,
                            'ultimo_error' => null,
                            'procesado_en' => now(),
                            'actualizado_en' => now(),
                        ]);
                } catch (Throwable $error) {
                    report($error);
                    $intentos = (int) $item->intentos + 1;
                    DB::table(ColaRecepcion::ITEMS)
                        ->where(['id_lote' => $this->idLote, 'version' => $this->version, 'id_estudiante' => $idEstudiante])
                        ->update([
                            'estado' => $intentos >= 3 ? 'Error' : 'Pendiente',
                            'intentos' => $intentos,
                            'ultimo_error' => mb_substr($error->getMessage(), 0, 500),
                            'actualizado_en' => now(),
                        ]);
                }
            });
        }

        $resumen = DB::table(ColaRecepcion::ITEMS)
            ->where(['id_lote' => $this->idLote, 'version' => $this->version])
            ->selectRaw("count(*) filter (where estado = 'Pendiente') as pendientes")
            ->selectRaw("count(*) filter (where estado = 'Error') as errores")
            ->first();

        $quedanPendientes = (int) ($resumen->pendientes ?? 0) > 0;
        $hayErrores = (int) ($resumen->errores ?? 0) > 0;

        DB::table(ColaRecepcion::TRABAJOS)
            ->where(['id_lote' => $this->idLote, 'version' => $this->version])
            ->update([
                'estado' => $quedanPendientes ? 'Pendiente' : ($hayErrores ? 'Con errores' : 'Completado'),
                'reservado_hasta' => $quedanPendientes ? now()->addMinutes(6) : null,
                'actualizado_en' => now(),
            ]);

        if ($quedanPendientes && $this->job !== null) {
            $this->release(30);
        }
    }
}
