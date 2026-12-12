<?php

namespace App\Modules\SeguimientoEstudiante\Services\Indicadores;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Informes\InformeF7Service;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\NivelacionAutomatizacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\PerfilIngresoF1Service;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\ResultadosYCierreNivelacionService;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Shared\Services\Integraciones\CalidadParaSeguimiento;
use Illuminate\Support\Facades\DB;

final class IndicadoresSeguimientoService
{
    public const CODIGOS = [
        'M01.04/PG-I1',
        'M01.04/PG-I2',
        'M01.04/PG-I3',
        'M01.04/PG-I4',
        'M01.04/PG-I5',
        'M01.04/PG-I6',
        'M01.04/PG-I7',
        'M01.04/PG-I8',
    ];

    public function __construct(private readonly CalidadParaSeguimiento $calidad) {}

    /**
     * Calcula las variables de origen (numerador/denominador) desde las tablas reales
     * de Seguimiento al Estudiante para proyectarlas a Calidad.
     *
     * @param  ?array{satisfechos?:?float,encuestados?:?float}  $encuestaI8
     * @return list<array{codigo:string,numerador:?float,denominador:?float,cohorte:?string,observacion:string}>
     */
    public function calcularOrigen(int $escuela, int $periodo, ?string $cohorte = null, ?array $encuestaI8 = null): array
    {
        $cohorteVal = $cohorte ?: (string) intdiv($periodo, 100);

        // I1: Ingresantes F1 confirmados sin necesidad obligatoria ni pendiente
        $confirmados = DB::table(PerfilIngresoF1Service::PERFILES)
            ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo, 'estado' => 'Confirmado'])
            ->pluck('id_estudiante');
        $denI1 = (float) $confirmados->count();
        $numI1 = 0.0;
        if ($denI1 > 0) {
            $conBrecha = DB::table(NivelacionAutomatizacionService::DIAGNOSTICOS)
                ->whereIn('id_estudiante', $confirmados)
                ->where('activo', true)
                ->whereIn('nivel', ['BAJO', 'PENDIENTE_DATOS'])
                ->distinct()->count('id_estudiante');
            $numI1 = max(0.0, $denI1 - $conBrecha);
        }

        // I2 & I3: Resultados oficiales de nivelación aprobados vs evaluados
        $evalNivelacion = DB::table(ResultadosYCierreNivelacionService::ENTREGAS.' as ent')
            ->join(NivelacionAutomatizacionService::PROGRAMAS.' as pr', 'pr.id_programa', '=', 'ent.id_programa')
            ->where(['pr.id_escuela' => $escuela, 'pr.id_periodo' => $periodo, 'ent.estado' => 'Procesada'])
            ->select('ent.id_participante', 'ent.clasificacion')
            ->get();
        $denNiv = (float) $evalNivelacion->pluck('id_participante')->unique()->count();
        $numNiv = (float) $evalNivelacion->where('clasificacion', 'ADECUADO')->pluck('id_participante')->unique()->count();

        // I4: Deserción por cohorte (continuidad confirmada NO_MATRICULADO)
        $contQuery = DB::table(ContinuidadService::REGISTROS.' as c')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->where(['e.id_escuela' => $escuela, 'c.id_periodo' => $periodo]);
        $denI4 = (float) (clone $contQuery)->distinct()->count('c.id_estudiante');
        $numI4 = (float) (clone $contQuery)->where('c.estado', 'NO_MATRICULADO')->distinct()->count('c.id_estudiante');

        // I5: Desaprobados por cohorte y experiencia curricular desde evaluaciones SAT / notas
        $notasSat = DB::table(CorteSat::EVALUACIONES.' as ev')
            ->join(CorteSat::CRITERIOS.' as cr', 'cr.id', '=', 'ev.id_criterio')
            ->where(['cr.id_escuela' => $escuela, 'cr.id_periodo' => $periodo]);
        $denI5 = (float) (clone $notasSat)->count();
        $numI5 = (float) (clone $notasSat)->whereIn('ev.nivel', ['NEGRA', 'ROJA'])->count();

        // I6: Finalización en tiempo esperado en expediente longitudinal
        $expQuery = DB::table(ExpedienteLongitudinalService::TABLA.' as exp')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'exp.id_estudiante')
            ->where('e.id_escuela', $escuela);
        $denI6 = (float) (clone $expQuery)->count();
        $numI6 = (float) (clone $expQuery)->where('exp.ciclo', 'CERRADO')->count();

        // I7: Logro de objetivos según F7 consolidado vigente
        $consolidado = DB::table(InformeF7Service::CONSOLIDADOS)
            ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])
            ->orderByDesc('version')->first();
        $resumenF7 = $consolidado !== null ? json_decode((string) $consolidado->resumen_json, true, 512, JSON_THROW_ON_ERROR) : null;
        $numI7 = $resumenF7 !== null ? (float) ($resumenF7['atendidas'] ?? 0) : null;
        $denI7 = $resumenF7 !== null ? (float) (($resumenF7['atendidas'] ?? 0) + ($resumenF7['inasistencias'] ?? 0) + ($resumenF7['no_realizadas'] ?? 0)) : null;

        // I8: Satisfacción (opcional si se entrega resumen de encuesta; si no, sin_datos en Calidad)
        $numI8 = isset($encuestaI8['satisfechos']) ? (float) $encuestaI8['satisfechos'] : null;
        $denI8 = isset($encuestaI8['encuestados']) ? (float) $encuestaI8['encuestados'] : null;

        return [
            ['codigo' => 'M01.04/PG-I1', 'numerador' => $denI1 > 0 ? $numI1 : null, 'denominador' => $denI1 > 0 ? $denI1 : null, 'cohorte' => $cohorteVal, 'observacion' => 'Calculado desde F1 confirmados.'],
            ['codigo' => 'M01.04/PG-I2', 'numerador' => $denNiv > 0 ? $numNiv : 0.0, 'denominador' => $denNiv, 'cohorte' => $cohorteVal, 'observacion' => 'Competencias generales de nivelación.'],
            ['codigo' => 'M01.04/PG-I3', 'numerador' => $denNiv > 0 ? $numNiv : 0.0, 'denominador' => $denNiv, 'cohorte' => $cohorteVal, 'observacion' => 'Competencias específicas de nivelación.'],
            ['codigo' => 'M01.04/PG-I4', 'numerador' => $denI4 > 0 ? $numI4 : null, 'denominador' => $denI4 > 0 ? $denI4 : null, 'cohorte' => $cohorteVal, 'observacion' => 'Deserción registrada en continuidad.'],
            ['codigo' => 'M01.04/PG-I5', 'numerador' => $denI5 > 0 ? $numI5 : null, 'denominador' => $denI5 > 0 ? $denI5 : null, 'cohorte' => $cohorteVal, 'observacion' => 'Riesgo alto/desaprobación en corte SAT.'],
            ['codigo' => 'M01.04/PG-I6', 'numerador' => $denI6 > 0 ? $numI6 : null, 'denominador' => $denI6 > 0 ? $denI6 : null, 'cohorte' => $cohorteVal, 'observacion' => 'Egreso oportuno en expediente longitudinal.'],
            ['codigo' => 'M01.04/PG-I7', 'numerador' => $numI7, 'denominador' => $denI7, 'cohorte' => $cohorteVal, 'observacion' => 'Logro de metas desde F7 consolidado.'],
            ['codigo' => 'M01.04/PG-I8', 'numerador' => $numI8, 'denominador' => $denI8, 'cohorte' => $cohorteVal, 'observacion' => 'Encuesta de satisfacción de tutoría y consejería.'],
        ];
    }

    /**
     * Proyecta las mediciones calculadas hacia Calidad (`MeasurementService`).
     *
     * @param  ?array{satisfechos?:?float,encuestados?:?float}  $encuestaI8
     * @return list<array{id:?int,codigo:string,value:?float,state:string,message:string}>
     */
    public function sincronizarACalidad(User $actor, int $escuela, int $periodo, ?string $cohorte = null, ?array $encuestaI8 = null): array
    {
        $origenes = $this->calcularOrigen($escuela, $periodo, $cohorte, $encuestaI8);
        $resultados = [];

        foreach ($origenes as $fila) {
            $resultados[] = $this->calidad->enviarMedicion([
                'codigo' => $fila['codigo'],
                'id_periodo' => $periodo,
                'cohorte' => $fila['cohorte'],
                'numerador' => $fila['numerador'],
                'denominador' => $fila['denominador'],
                'observacion' => $fila['observacion'],
            ], (int) $actor->getKey());
        }

        return $resultados;
    }
}
