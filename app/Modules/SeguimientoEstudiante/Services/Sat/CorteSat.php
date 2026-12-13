<?php

namespace App\Modules\SeguimientoEstudiante\Services\Sat;

use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CorteSat
{
    public const CRITERIOS = 'seguimiento_estudiante.sat_criterio';

    public const EVALUACIONES = 'seguimiento_estudiante.sat_evaluacion';

    public const ALERTAS = 'seguimiento_estudiante.alerta_sat';

    public const PARAMETROS = 'seguimiento_estudiante.parametro_sat';

    private const PARAMETROS_BASE = [
        'SAT_NOTAS' => ['Notas parciales bajo umbral configurado', '<', 11, 'Medio'],
        'SAT_ASISTENCIA' => ['Porcentaje de inasistencias sobre umbral', '>=', 20, 'Medio'],
        'SAT_REPETICION' => ['Matrícula reiterada en asignatura', '>=', 2, 'Alto'],
        'SAT_CRITICA' => ['Prioridad crítica por tercera o mayor matrícula', '>=', 3, 'Alto'],
    ];

    public function __construct(private readonly MatriculasParaRecepcion $matriculas) {}

    public function procesar(int $escuela, int $periodo, ?int $soloEstudiante = null): int
    {
        return DB::transaction(function () use ($escuela, $periodo, $soloEstudiante) {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["ses-sat-$escuela-$periodo"]);
            $criterio = DB::table(self::CRITERIOS)->where('id_escuela', $escuela)->where('id_periodo', $periodo)
                ->whereDate('corte', '<=', now('America/Lima')->toDateString())->orderByDesc('revision')->first();
            if (! $criterio) {
                return 0;
            }

            $reglas = json_decode($criterio->reglas, true, flags: JSON_THROW_ON_ERROR);
            $desde = CarbonImmutable::parse($criterio->corte, 'America/Lima')->subDays((int) $reglas['vigencia'])->toDateString();
            $detalles = $this->matriculas->detallesVigentesAlCorte($escuela, $periodo, $criterio->corte, $soloEstudiante);
            $vecesCorte = $this->repeticionesDeCorte($escuela, $periodo, $criterio->corte, $soloEstudiante);
            $parametros = $this->asegurarParametros();
            $cambios = 0;

            foreach ($detalles as $d) {
                $notas = $this->matriculas->notasEnRangoPorDetalle((int) $d->id_detalle, (int) $d->id_seccion, $desde, $criterio->corte);
                $asistencias = DB::table('seguimiento_estudiante.v_asistencia_corte')
                    ->where('id_escuela', $escuela)
                    ->where('id_periodo', $periodo)
                    ->where('id_detalle', $d->id_detalle)
                    ->whereBetween('fecha_corte', [$desde, $criterio->corte])
                    ->orderByDesc('fecha_corte')
                    ->orderBy('id_lote')
                    ->get(['fecha_corte', 'id_lote', 'version', 'total', 'faltas']);
                $asistencias = $asistencias->where('fecha_corte', $asistencias->first()?->fecha_corte)->values();
                $minAsistencias = (int) ($reglas['min_asistencias'] ?? 3);
                $asistenciaOficial = $asistencias->isEmpty()
                    ? $this->matriculas->asistenciaOficialPorDetalle((int) $d->id_detalle, $desde, $criterio->corte, $minAsistencias)
                    : null;

                $claveSeccion = $d->id_estudiante.'-'.$d->id_seccion;
                $intentos = $vecesCorte[$claveSeccion] ?? [];
                if ($intentos === []) {
                    $oficiales = $this->matriculas->resumenEstudiante($escuela, $periodo, (int) $d->id_estudiante)['veces_oficiales'] ?? [];
                    if (isset($oficiales[(int) $d->id_seccion])) {
                        $intentos = [['veces' => (int) $oficiales[(int) $d->id_seccion], 'origen' => 'gestion_matriculas']];
                    }
                }

                $senales = [];
                $faltantes = [];
                $parciales = $notas->reject(fn ($nota) => $this->esEvaluacionNoParcial((string) $nota->nombre));
                if ($parciales->count() < (int) $reglas['min_parciales']) {
                    $faltantes[] = 'Evaluaciones parciales insuficientes';
                }
                if ($parciales->isNotEmpty() && (float) $parciales->min('valor') < (float) $reglas['preventiva']) {
                    $peor = (float) $parciales->min('valor');
                    $senales['NOTAS'] = [
                        'nivel' => $peor < (float) $reglas['critica'] ? 'ROJA' : 'AMARILLA',
                        'valor' => $peor,
                    ];
                }

                $valoresRepeticion = array_values(array_unique(array_column($intentos, 'veces')));
                if (count($valoresRepeticion) !== 1) {
                    $faltantes[] = 'Número de matrícula sin confirmar';
                } else {
                    $veces = (int) $valoresRepeticion[0];
                    if ($veces >= (int) $reglas['repeticion_critica']) {
                        $senales['CRITICA'] = ['nivel' => 'NEGRA', 'valor' => $veces];
                    } elseif ($veces >= (int) $reglas['repeticion_alta']) {
                        $senales['REPETICION'] = ['nivel' => 'ROJA', 'valor' => $veces];
                    } elseif ($veces >= (int) $reglas['repeticion_preventiva']) {
                        $senales['REPETICION'] = ['nivel' => 'AMARILLA', 'valor' => $veces];
                    }
                }

                if ($asistencias->isNotEmpty()) {
                    if ($asistencias->unique(fn ($a) => "$a->total-$a->faltas")->count() !== 1) {
                        $faltantes[] = 'Sin consolidado de asistencia inequívoco y vigente';
                    } else {
                        $a = $asistencias->first();
                        $porcentaje = round(100 * $a->faltas / $a->total, 1);
                        if ($porcentaje >= (float) $reglas['ausencia']) {
                            $senales['ASISTENCIA'] = ['nivel' => 'AMARILLA', 'valor' => $porcentaje];
                        }
                    }
                } elseif ($asistenciaOficial !== null) {
                    if (! ($asistenciaOficial->suficiente ?? false)) {
                        $faltantes[] = 'Cobertura de asistencia diaria insuficiente al corte';
                    } else {
                        $porcentaje = round(100 * $asistenciaOficial->faltas / $asistenciaOficial->total, 1);
                        if ($porcentaje >= (float) $reglas['ausencia']) {
                            $senales['ASISTENCIA'] = ['nivel' => 'AMARILLA', 'valor' => $porcentaje];
                        }
                    }
                } else {
                    $faltantes[] = 'Sin consolidado de asistencia inequívoco y vigente';
                }

                $nivel = collect(['NEGRA', 'ROJA', 'AMARILLA'])
                    ->first(fn (string $n) => collect($senales)->contains('nivel', $n))
                    ?? ($faltantes !== [] ? 'SIN_INFORMACION' : 'VERDE');

                $evidencia = json_encode(compact('notas', 'asistencias', 'asistenciaOficial', 'intentos', 'faltantes', 'senales'), JSON_THROW_ON_ERROR);
                $huella = hash('sha256', $evidencia);
                $claveEvaluacion = ['id_criterio' => $criterio->id, 'id_estudiante' => $d->id_estudiante, 'id_seccion' => $d->id_seccion];
                $ultimaEval = DB::table(self::EVALUACIONES)->where($claveEvaluacion)->orderByDesc('id')->first(['id', 'huella', 'nivel']);

                if ($ultimaEval && $ultimaEval->huella === $huella) {
                    $idEvaluacion = (int) $ultimaEval->id;
                } else {
                    $idEvaluacion = (int) DB::table(self::EVALUACIONES)->insertGetId(
                        $claveEvaluacion + ['huella' => $huella, 'nivel' => $nivel, 'evidencia' => $evidencia]
                    );
                    $cambios++;
                }

                $this->sincronizarAlertas(
                    escuela: $escuela,
                    periodo: $periodo,
                    estudiante: (int) $d->id_estudiante,
                    seccion: (int) $d->id_seccion,
                    idEvaluacion: $idEvaluacion,
                    senales: $senales,
                    parametros: $parametros,
                );
            }

            return $cambios;
        }, 3);
    }

    private function esEvaluacionNoParcial(string $nombre): bool
    {
        $normalizado = preg_replace('/[^A-Z]/', '', Str::ascii(mb_strtoupper($nombre))) ?? '';
        foreach (['FINAL', 'NPR', 'PF', 'PROMEDIO', 'RESUMEN', 'RECORD'] as $excluido) {
            if ($normalizado === $excluido || str_contains($normalizado, $excluido)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, list<array{veces:int,corte:string,origen:string}>> */
    private function repeticionesDeCorte(int $escuela, int $periodo, string $corte, ?int $soloEstudiante = null): array
    {
        $filas = DB::table('seguimiento_estudiante.v_matricula_corte')
            ->where('id_escuela', $escuela)
            ->where('id_periodo', $periodo)
            ->where('fecha_corte', '<=', $corte)
            ->when($soloEstudiante !== null, fn ($q) => $q->where('id_estudiante', $soloEstudiante))
            ->orderByDesc('fecha_corte')
            ->orderBy('id_lote')
            ->get(['id_estudiante', 'id_seccion', 'veces', 'fecha_corte']);

        $porSeccion = [];
        foreach ($filas as $fila) {
            $clave = $fila->id_estudiante.'-'.$fila->id_seccion;
            $fecha = $porSeccion[$clave][0]['corte'] ?? '';
            if ($fila->fecha_corte < $fecha) {
                continue;
            }
            if ($fila->fecha_corte > $fecha) {
                $porSeccion[$clave] = [];
            }
            $porSeccion[$clave][] = ['veces' => (int) $fila->veces, 'corte' => (string) $fila->fecha_corte, 'origen' => 'v_matricula_corte'];
        }

        return $porSeccion;
    }

    /** @return array<string, int> */
    private function asegurarParametros(): array
    {
        foreach (self::PARAMETROS_BASE as $codigo => [$descripcion, $operador, $umbral, $riesgo]) {
            DB::table(self::PARAMETROS)->insertOrIgnore([
                'codigo' => $codigo,
                'descripcion' => $descripcion,
                'operador' => $operador,
                'umbral' => $umbral,
                'nivel_riesgo' => $riesgo,
                'activo' => true,
            ]);
        }

        return DB::table(self::PARAMETROS)
            ->whereIn('codigo', array_keys(self::PARAMETROS_BASE))
            ->pluck('id_parametro', 'codigo')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function sincronizarAlertas(
        int $escuela,
        int $periodo,
        int $estudiante,
        int $seccion,
        int $idEvaluacion,
        array $senales,
        array $parametros,
    ): void {
        $existentes = DB::table(self::ALERTAS)
            ->where([
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'id_estudiante' => $estudiante,
                'id_seccion' => $seccion,
            ])
            ->whereNotNull('senal')
            ->lockForUpdate()
            ->get()
            ->keyBy('senal');

        foreach ($senales as $senal => $datos) {
            $codigoParam = 'SAT_'.$senal;
            $actual = $existentes->get($senal);

            if ($actual === null) {
                DB::table(self::ALERTAS)->insert([
                    'id_escuela' => $escuela,
                    'id_periodo' => $periodo,
                    'id_estudiante' => $estudiante,
                    'id_seccion' => $seccion,
                    'senal' => $senal,
                    'id_parametro' => $parametros[$codigoParam],
                    'id_evaluacion' => $idEvaluacion,
                    'valor_detectado' => $datos['valor'],
                    'estado' => 'Abierta',
                    'requiere_revision' => false,
                    'generada_en' => now('America/Lima')->toIso8601String(),
                ]);

                continue;
            }

            $cambioEvaluacion = (int) $actual->id_evaluacion !== $idEvaluacion;
            $cambioValor = (string) $actual->valor_detectado !== (string) $datos['valor'];

            if ($actual->estado === 'Abierta') {
                if ($cambioEvaluacion || $cambioValor) {
                    DB::table(self::ALERTAS)->where('id_alerta', $actual->id_alerta)->update([
                        'id_evaluacion' => $idEvaluacion,
                        'valor_detectado' => $datos['valor'],
                    ]);
                }

                continue;
            }

            if ($cambioEvaluacion) {
                DB::table(self::ALERTAS)->where('id_alerta', $actual->id_alerta)->update([
                    'id_evaluacion' => $idEvaluacion,
                    'valor_detectado' => $datos['valor'],
                    'estado' => 'Abierta',
                    'requiere_revision' => true,
                    'cerrada_en' => null,
                ]);
            }
        }

        foreach ($existentes as $senal => $actual) {
            if (! isset($senales[$senal]) && $actual->estado === 'Abierta') {
                $cierre = now('America/Lima')->max(CarbonImmutable::parse($actual->generada_en, 'America/Lima'))->toIso8601String();
                DB::table(self::ALERTAS)->where('id_alerta', $actual->id_alerta)->update([
                    'id_evaluacion' => $idEvaluacion,
                    'estado' => 'Cerrada',
                    'requiere_revision' => false,
                    'cerrada_en' => $cierre,
                    'motivo' => 'Evidencia regularizada en nueva evaluación.',
                ]);
            }
        }
    }
}
