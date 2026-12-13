<?php

namespace App\Modules\SeguimientoEstudiante\Services\Sat;

use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Illuminate\Support\Facades\DB;

final class TrayectoriaService
{
    public const TABLA = 'seguimiento_estudiante.trayectoria_evaluacion';

    public function __construct(private readonly MatriculasParaRecepcion $matriculas) {}

    public function evaluar(int $escuela, int $periodo, int $estudiante): array
    {
        $fechaInicio = DB::table('core.periodo_academico')->where('id_periodo', $periodo)->value('fecha_inicio');
        $previos = $fechaInicio
            ? $this->matriculas->historialPrevioPorCurso($estudiante, (string) $fechaInicio)
            : collect();

        $porCurso = $previos->groupBy('codigo_curso');
        $conRepeticionDesaprobada = false;
        $todasRepeticionesAprobadas = true;
        $hayRepeticiones = false;
        $todasConMejora = true;
        $todosPeriodosCerrados = $previos->isNotEmpty() && $previos->every(fn ($r) => $r->periodo_estado === 'Cerrado');

        foreach ($porCurso as $intentos) {
            if ($intentos->count() < 2) {
                continue;
            }
            $hayRepeticiones = true;
            $ultimo = $intentos->last();
            $primero = $intentos->first();

            if ($ultimo->periodo_estado === 'Cerrado' && $ultimo->condicion === 'Desaprobado') {
                $conRepeticionDesaprobada = true;
            }
            if (! ($ultimo->periodo_estado === 'Cerrado' && $ultimo->condicion === 'Aprobado')) {
                $todasRepeticionesAprobadas = false;
            }
            if ($primero->nota_final === null || $ultimo->nota_final === null || (float) $ultimo->nota_final <= (float) $primero->nota_final) {
                $todasConMejora = false;
            }
        }

        $clasificacion = match (true) {
            $conRepeticionDesaprobada => 'DIFICULTADES_PERSISTENTES',
            $hayRepeticiones && $todasRepeticionesAprobadas => 'EN_RECUPERACION',
            $hayRepeticiones && $todasConMejora => 'INDICIOS_RECUPERACION',
            ! $hayRepeticiones && $todosPeriodosCerrados => 'ESTABLE',
            default => 'POR_VERIFICAR',
        };

        $detalle = [
            'cursos_analizados' => $porCurso->keys()->values()->all(),
            'con_repeticion' => $hayRepeticiones,
            'periodos_previos_cerrados' => $todosPeriodosCerrados,
        ];
        $huella = hash('sha256', $clasificacion.'|'.json_encode($detalle, JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($escuela, $periodo, $estudiante, $clasificacion, $detalle, $huella): void {
            $actual = DB::table(self::TABLA)->where(['id_estudiante' => $estudiante, 'id_periodo' => $periodo])->lockForUpdate()->first();
            if ($actual === null) {
                DB::table(self::TABLA)->insert([
                    'id_estudiante' => $estudiante,
                    'id_periodo' => $periodo,
                    'clasificacion' => $clasificacion,
                    'detalle' => json_encode($detalle, JSON_THROW_ON_ERROR),
                    'historial' => '[]',
                    'huella' => $huella,
                ]);
            } elseif ($actual->huella !== $huella) {
                $historial = json_decode($actual->historial, true, flags: JSON_THROW_ON_ERROR);
                $historial[] = [
                    'clasificacion' => $actual->clasificacion,
                    'huella' => $actual->huella,
                    'evaluado_en' => $actual->evaluado_en,
                ];
                DB::table(self::TABLA)->where('id', $actual->id)->update([
                    'clasificacion' => $clasificacion,
                    'detalle' => json_encode($detalle, JSON_THROW_ON_ERROR),
                    'historial' => json_encode($historial, JSON_THROW_ON_ERROR),
                    'huella' => $huella,
                    'evaluado_en' => now(),
                ]);
            }

            $this->actualizarSituacionAcademica($escuela, $periodo, $estudiante, $clasificacion);
        });

        return compact('clasificacion', 'detalle', 'huella');
    }

    private function actualizarSituacionAcademica(int $escuela, int $periodo, int $estudiante, string $clasificacion): void
    {
        $filas = $this->matriculas->notasFinalesPeriodo($escuela, $periodo, $estudiante);
        if ($filas->isEmpty()) {
            return;
        }

        $conNota = $filas->whereNotNull('nota_final');
        $todasTienenNota = $conNota->count() === $filas->count();
        $creditosTotales = (float) $conNota->sum('creditos');
        $promedio = $todasTienenNota && $creditosTotales > 0
            ? round($conNota->sum(fn ($f) => (float) $f->nota_final * (float) $f->creditos) / $creditosTotales, 2)
            : null;
        $aprobados = (float) $conNota->filter(fn ($f) => (float) $f->nota_final >= 10.5)->sum('creditos');
        $desaprobados = (float) $conNota->filter(fn ($f) => (float) $f->nota_final < 10.5)->sum('creditos');

        DB::table('seguimiento_estudiante.situacion_academica')->updateOrInsert(
            ['id_estudiante' => $estudiante, 'id_periodo' => $periodo],
            [
                'promedio_ponderado' => $promedio,
                'creditos_aprobados' => $aprobados,
                'creditos_desaprobados' => $desaprobados,
                'condicion' => 'Trayectoria: '.$clasificacion,
                'calculado_en' => now(),
            ],
        );
    }
}
