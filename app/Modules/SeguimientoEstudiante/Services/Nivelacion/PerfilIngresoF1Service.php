<?php

namespace App\Modules\SeguimientoEstudiante\Services\Nivelacion;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AvisoTutoriaService;
use App\Shared\Services\Integraciones\AdmisionYAulaParaNivelacion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PerfilIngresoF1Service
{
    public const PERFILES = 'seguimiento_estudiante.perfil_ingreso';

    public const BRECHAS = 'seguimiento_estudiante.brecha_ingreso';

    public const REVISIONES = 'seguimiento_estudiante.perfil_ingreso_revision';

    public const INCIDENCIAS = 'seguimiento_estudiante.incidencia_ingreso';

    public function __construct(
        private readonly AdmisionYAulaParaNivelacion $integracion,
        private readonly CriteriosNivelacionService $criterios,
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly NivelacionAutomatizacionService $automatizacion,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    /**
     * Registra o actualiza un F1 individual con trazabilidad, validando criterios
     * vigentes y distinguiendo estrictamente puntaje 0 válido de área ausente.
     *
     * @param  array<string, mixed>  $entrada
     */
    public function recepcionar(User $actor, int $estudianteId, int $periodo, array $entrada, ?int $versionEsperada = null): object
    {
        $procedencia = $this->integracion->validarProcedencia($entrada, 'F1');

        return DB::transaction(function () use ($actor, $estudianteId, $periodo, $entrada, $procedencia, $versionEsperada): object {
            $est = DB::table('core.estudiante')->where('id_estudiante', $estudianteId)->first(['id_estudiante', 'id_persona', 'id_escuela', 'estado']);
            throw_if($est === null || $est->estado !== 'Activo', ModelNotFoundException::class);

            $escuela = (int) $est->id_escuela;
            $config = $this->criterios->configuracion($escuela);
            $anioIngreso = (int) ($entrada['anio_ingreso'] ?? now('America/Lima')->year);
            $alcance = $anioIngreso < (int) $config->anio_inicio ? 'ANTECEDENTE_NO_RETROACTIVO' : 'INGRESANTE';

            $perfil = DB::table(self::PERFILES)->where('id_estudiante', $estudianteId)->lockForUpdate()->first();
            if ($perfil === null) {
                $idPerfil = (int) DB::table(self::PERFILES)->insertGetId([
                    'id_estudiante' => $estudianteId,
                    'id_escuela' => $escuela,
                    'id_periodo' => $periodo,
                    'anio_ingreso' => $anioIngreso,
                    'puntaje_ingreso' => isset($entrada['puntaje_ingreso']) ? (float) $entrada['puntaje_ingreso'] : null,
                    'colegio_procedencia' => $entrada['colegio_procedencia'] ?? null,
                    'modalidad_ingreso' => $entrada['modalidad_ingreso'] ?? null,
                    'fecha_evaluacion' => $procedencia['fecha_corte'],
                    'estado' => 'Incompleto',
                    'version_actual' => 0,
                ], 'id_perfil');
                $perfil = DB::table(self::PERFILES)->where('id_perfil', $idPerfil)->lockForUpdate()->first();
            }

            if ($versionEsperada !== null && (int) $perfil->version_actual !== $versionEsperada) {
                throw ValidationException::withMessages(['version' => 'El F1 del estudiante cambió desde la última consulta.']);
            }

            $criteriosVigentes = $this->criterios->vigentes($escuela, $periodo);
            if ($criteriosVigentes->isEmpty()) {
                throw ValidationException::withMessages(['criterios' => 'No existen criterios de diagnóstico vigentes aprobados para la escuela y período.']);
            }

            $evaluacionesInput = collect($entrada['evaluaciones'] ?? [])->keyBy(fn (array $item) => strtoupper(trim((string) ($item['dimension'] ?? ''))));
            $evaluacionesNorm = [];
            $faltantes = [];
            $errores = [];
            $diagnosticosCalculados = [];

            foreach ($criteriosVigentes as $crit) {
                $codDim = strtoupper((string) $crit->dimension_codigo);
                $item = $evaluacionesInput->get($codDim);
                $codigoError = null;
                $puntaje = null;

                if ($item === null || ! array_key_exists('puntaje', $item) || $item['puntaje'] === null || $item['puntaje'] === '') {
                    $codigoError = 'AREA_NO_RECIBIDA';
                } elseif (! is_numeric($item['puntaje']) || ! is_finite((float) $item['puntaje'])) {
                    $codigoError = 'PUNTAJE_INVALIDO';
                } elseif (empty($item['verificada'] ?? true)) {
                    $codigoError = 'FUENTE_NO_VERIFICADA';
                } else {
                    $escMin = isset($item['escala_min']) ? (float) $item['escala_min'] : (float) $crit->escala_min;
                    $escMax = isset($item['escala_max']) ? (float) $item['escala_max'] : (float) $crit->escala_max;
                    $val = (float) $item['puntaje'];
                    if (abs($escMin - (float) $crit->escala_min) > 0.001 || abs($escMax - (float) $crit->escala_max) > 0.001) {
                        $codigoError = 'ESCALA_NO_VERIFICADA';
                    } elseif ($val < (float) $crit->escala_min || $val > (float) $crit->escala_max) {
                        $codigoError = 'PUNTAJE_INVALIDO';
                    } else {
                        $puntaje = $val;
                    }
                }

                if ($codigoError !== null && $alcance === 'INGRESANTE') {
                    $faltantes[] = ['dimension' => $codDim, 'codigo_error' => $codigoError];
                    $errores[] = "{$codDim}: {$codigoError}";
                }

                $nivel = $codigoError !== null
                    ? 'PENDIENTE_DATOS'
                    : $this->criterios->clasificar((float) $puntaje, $crit);

                $obligatoriedad = match ($nivel) {
                    'BAJO' => 'OBLIGATORIO',
                    'INTERMEDIO' => 'VOLUNTARIO',
                    default => 'NO_APLICA',
                };
                $estadoUbicacion = match ($alcance === 'ANTECEDENTE_NO_RETROACTIVO' ? 'FUERA' : $nivel) {
                    'FUERA' => 'FUERA_DE_ALCANCE',
                    'BAJO', 'INTERMEDIO' => 'PENDIENTE_OFERTA',
                    default => 'NO_REQUIERE',
                };

                $evaluacionesNorm[$codDim] = [
                    'dimension' => $codDim,
                    'puntaje' => $puntaje,
                    'nivel' => $nivel,
                    'codigo_error' => $codigoError,
                ];

                $diagnosticosCalculados[] = [
                    'criterio' => $crit,
                    'puntaje' => $puntaje,
                    'nivel' => $nivel,
                    'obligatoriedad' => $obligatoriedad,
                    'estado_ubicacion' => $estadoUbicacion,
                    'codigo_error' => $codigoError,
                ];
            }

            $estadoPerfil = $faltantes !== [] ? 'Incompleto' : 'Pendiente confirmación';
            $criteriosHuella = hash('sha256', json_encode($criteriosVigentes->pluck('huella', 'id')->all(), JSON_THROW_ON_ERROR));
            $huellaPayload = [
                'alcance' => $alcance,
                'anio_ingreso' => $anioIngreso,
                'modalidad_ingreso' => $entrada['modalidad_ingreso'] ?? null,
                'evaluaciones' => $evaluacionesNorm,
                'faltantes' => $faltantes,
                'criterios' => $criteriosHuella,
            ];
            $huella = hash('sha256', json_encode($huellaPayload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

            if ($perfil->huella_actual === $huella && (int) $perfil->version_actual > 0) {
                return DB::table(self::REVISIONES)->where(['id_perfil' => $perfil->id_perfil, 'version' => $perfil->version_actual])->first();
            }

            $procedenciaConCriterios = $procedencia + ['criterios_huella' => $criteriosHuella];
            $nuevaVersion = (int) $perfil->version_actual + 1;
            $revisionId = (int) DB::table(self::REVISIONES)->insertGetId([
                'id_perfil' => $perfil->id_perfil,
                'id_estudiante' => $estudianteId,
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'version' => $nuevaVersion,
                'alcance' => $alcance,
                'modalidad_ingreso' => $entrada['modalidad_ingreso'] ?? null,
                'procedencia_json' => json_encode($procedenciaConCriterios, JSON_THROW_ON_ERROR),
                'evaluaciones_json' => json_encode($evaluacionesNorm, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                'faltantes_json' => json_encode($faltantes, JSON_THROW_ON_ERROR),
                'errores_json' => json_encode($errores, JSON_THROW_ON_ERROR),
                'estado' => $estadoPerfil,
                'huella' => $huella,
                'fuente' => $procedencia['fuente'],
                'referencia' => $procedencia['referencia'],
                'fecha_corte' => $procedencia['fecha_corte'],
                'registrado_por' => $actor->getKey(),
            ]);

            DB::table(self::PERFILES)->where('id_perfil', $perfil->id_perfil)->update([
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'anio_ingreso' => $anioIngreso,
                'puntaje_ingreso' => isset($entrada['puntaje_ingreso']) ? (float) $entrada['puntaje_ingreso'] : $perfil->puntaje_ingreso,
                'colegio_procedencia' => $entrada['colegio_procedencia'] ?? $perfil->colegio_procedencia,
                'modalidad_ingreso' => $entrada['modalidad_ingreso'] ?? $perfil->modalidad_ingreso,
                'fecha_evaluacion' => $procedencia['fecha_corte'],
                'estado' => $estadoPerfil,
                'version_actual' => $nuevaVersion,
                'huella_actual' => $huella,
                'confirmado_por' => null,
                'confirmado_en' => null,
            ]);

            $this->sincronizarBrechasEIncidencias($perfil->id_perfil, $estudianteId, $escuela, $periodo, $alcance, $procedencia, $revisionId, $diagnosticosCalculados);

            if ($faltantes !== []) {
                $coord = DB::table('seguimiento_estudiante.coordinacion_ambito')
                    ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])->value('id_persona');
                if ($coord !== null) {
                    $this->avisos->avisar((int) $coord, 'F1 incompleto detectado para un ingresante; revisa las incidencias abiertas.');
                }
            }

            return DB::table(self::REVISIONES)->where('id', $revisionId)->first();
        });
    }

    /** @return array{procesados:int,incompletos:int} */
    public function importarCsv(User $actor, int $escuela, int $periodo, string $contenidoCsv, array $procedenciaInput): array
    {
        $porEstudiante = $this->integracion->parsearCsvF1($contenidoCsv);
        $procesados = 0;
        $incompletos = 0;

        foreach ($porEstudiante as $codigo => $filas) {
            $est = DB::table('core.estudiante')
                ->where(['codigo_universitario' => $codigo, 'id_escuela' => $escuela, 'estado' => 'Activo'])
                ->first(['id_estudiante']);
            if ($est === null) {
                throw ValidationException::withMessages(['csv' => "El estudiante {$codigo} no pertenece a la escuela seleccionada."]);
            }

            $primera = $filas[0];
            $rev = $this->recepcionar($actor, (int) $est->id_estudiante, $periodo, $procedenciaInput + [
                'anio_ingreso' => $primera['anio_ingreso'] ?? now('America/Lima')->year,
                'modalidad_ingreso' => $primera['modalidad'] ?? null,
                'colegio_procedencia' => $primera['colegio'] ?? null,
                'evaluaciones' => $filas,
            ]);
            $procesados++;
            if ($rev->estado === 'Incompleto') {
                $incompletos++;
            }
        }

        return compact('procesados', 'incompletos');
    }

    public function confirmar(User $actor, int $personaCoordinador, int $estudianteId, int $periodo, int $version, ?int $escuelaEsperada = null): void
    {
        $conciliar = null;

        DB::transaction(function () use ($actor, $personaCoordinador, $estudianteId, $periodo, $version, $escuelaEsperada, &$conciliar): void {
            $perfil = DB::table(self::PERFILES)->where('id_estudiante', $estudianteId)->lockForUpdate()->first();
            throw_if(
                $perfil === null
                || (int) $perfil->id_periodo !== $periodo
                || ($escuelaEsperada !== null && (int) $perfil->id_escuela !== $escuelaEsperada),
                ModelNotFoundException::class,
            );

            $escuela = (int) $perfil->id_escuela;
            $ambito = $this->asignaciones->ambitos($personaCoordinador)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)->exists();
            throw_if(! $ambito, ModelNotFoundException::class);

            if ((int) $perfil->version_actual !== $version) {
                throw ValidationException::withMessages(['version' => 'El F1 cambió desde la consulta.']);
            }

            if ($perfil->estado === 'Confirmado') {
                return;
            }

            $incidenciasAbiertas = DB::table(self::INCIDENCIAS)
                ->where(['tipo' => 'F1_DATOS', 'id_estudiante' => $estudianteId, 'id_escuela' => $escuela, 'id_periodo' => $periodo, 'estado' => 'Abierta'])
                ->exists();
            if ($perfil->estado === 'Incompleto' || $incidenciasAbiertas) {
                throw ValidationException::withMessages(['estado' => 'No se puede confirmar un F1 con áreas o datos pendientes. Completa la fuente primero.']);
            }

            $revision = DB::table(self::REVISIONES)->where(['id_perfil' => $perfil->id_perfil, 'version' => $version])->first();
            throw_if($revision === null, ModelNotFoundException::class);

            $procedenciaRev = json_decode((string) $revision->procedencia_json, true, 512, JSON_THROW_ON_ERROR);
            $criteriosVigentes = $this->criterios->vigentes($escuela, $periodo);
            $criteriosHuellaActual = hash('sha256', json_encode($criteriosVigentes->pluck('huella', 'id')->all(), JSON_THROW_ON_ERROR));

            if (($procedenciaRev['criterios_huella'] ?? '') !== $criteriosHuellaActual) {
                throw ValidationException::withMessages(['criterios' => 'Los criterios cambiaron después del cálculo. Reevalúa el F1 antes de confirmar.']);
            }

            $ahora = $this->ahora();
            DB::table(self::PERFILES)->where('id_perfil', $perfil->id_perfil)->update([
                'estado' => 'Confirmado',
                'confirmado_por' => $actor->getKey(),
                'confirmado_en' => $ahora,
            ]);
            DB::table(self::REVISIONES)->where('id', $revision->id)->update([
                'estado' => 'Confirmado',
                'confirmado_por' => $actor->getKey(),
                'confirmado_en' => $ahora,
            ]);

            $conciliar = [$escuela, $periodo];
        });

        if ($conciliar !== null) {
            $this->automatizacion->conciliarAmbito($conciliar[0], $conciliar[1]);
        }
    }

    /** Reevalúa el F1 contra criterios vigentes; si cambia el diagnóstico, conserva historial e invalida confirmación previa. */
    public function reevaluar(User $actor, int $personaCoordinador, int $estudianteId, int $periodo, ?int $escuelaEsperada = null): object
    {
        return DB::transaction(function () use ($actor, $personaCoordinador, $estudianteId, $periodo, $escuelaEsperada): object {
            $perfil = DB::table(self::PERFILES)->where('id_estudiante', $estudianteId)->lockForUpdate()->first();
            throw_if(
                $perfil === null
                || (int) $perfil->id_periodo !== $periodo
                || ($escuelaEsperada !== null && (int) $perfil->id_escuela !== $escuelaEsperada),
                ModelNotFoundException::class,
            );

            $escuela = (int) $perfil->id_escuela;
            $ambito = $this->asignaciones->ambitos($personaCoordinador)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)->exists();
            throw_if(! $ambito, ModelNotFoundException::class);

            $ultima = DB::table(self::REVISIONES)->where('id_perfil', $perfil->id_perfil)->orderByDesc('version')->first();
            throw_if($ultima === null, ModelNotFoundException::class);

            $evaluaciones = array_values(json_decode((string) $ultima->evaluaciones_json, true, 512, JSON_THROW_ON_ERROR));

            return $this->recepcionar($actor, $estudianteId, $periodo, [
                'fuente' => $ultima->fuente,
                'referencia' => $ultima->referencia,
                'fecha_corte' => $ultima->fecha_corte,
                'anio_ingreso' => (int) $perfil->anio_ingreso,
                'modalidad_ingreso' => $perfil->modalidad_ingreso,
                'evaluaciones' => array_map(fn (array $e) => [
                    'dimension' => $e['dimension'],
                    'puntaje' => $e['puntaje'],
                    'verificada' => ($e['codigo_error'] ?? null) !== 'FUENTE_NO_VERIFICADA',
                ], $evaluaciones),
            ], (int) $perfil->version_actual);
        });
    }

    /** @param list<array<string, mixed>> $diagnosticosCalculados */
    private function sincronizarBrechasEIncidencias(
        int $idPerfil,
        int $estudianteId,
        int $escuela,
        int $periodo,
        string $alcance,
        array $procedencia,
        int $revisionId,
        array $diagnosticosCalculados,
    ): void {
        DB::table(self::BRECHAS)->where('id_perfil', $idPerfil)->delete();

        foreach ($diagnosticosCalculados as $item) {
            $crit = $item['criterio'];
            DB::table(self::BRECHAS)->insert([
                'id_perfil' => $idPerfil,
                'id_dimension' => $crit->id_dimension,
                'puntaje' => $item['puntaje'],
                'nivel' => $item['nivel'],
            ]);

            $ahora = $this->ahora();
            if ($alcance === 'ANTECEDENTE_NO_RETROACTIVO') {
                DB::table(self::INCIDENCIAS)
                    ->where(['tipo' => 'F1_DATOS', 'id_estudiante' => $estudianteId, 'id_dimension' => $crit->id_dimension, 'estado' => 'Abierta'])
                    ->update(['estado' => 'Fuera de alcance', 'resuelta_en' => $ahora, 'actualizado_en' => $ahora]);
            } elseif ($item['codigo_error'] !== null) {
                $abierta = DB::table(self::INCIDENCIAS)
                    ->where(['tipo' => 'F1_DATOS', 'id_estudiante' => $estudianteId, 'id_escuela' => $escuela, 'id_periodo' => $periodo, 'id_dimension' => $crit->id_dimension, 'estado' => 'Abierta'])
                    ->first();
                if ($abierta === null) {
                    DB::table(self::INCIDENCIAS)->insert([
                        'tipo' => 'F1_DATOS',
                        'id_estudiante' => $estudianteId,
                        'id_escuela' => $escuela,
                        'id_periodo' => $periodo,
                        'id_dimension' => $crit->id_dimension,
                        'codigo_error' => $item['codigo_error'],
                        'estado' => 'Abierta',
                        'fuente' => $procedencia['fuente'],
                        'referencia' => $procedencia['referencia'],
                        'detalle' => "Componente {$crit->dimension_codigo} incompleto ({$item['codigo_error']}).",
                    ]);
                } else {
                    DB::table(self::INCIDENCIAS)->where('id', $abierta->id)->update([
                        'codigo_error' => $item['codigo_error'],
                        'fuente' => $procedencia['fuente'],
                        'referencia' => $procedencia['referencia'],
                        'actualizado_en' => $ahora,
                    ]);
                }
            } else {
                DB::table(self::INCIDENCIAS)
                    ->where(['tipo' => 'F1_DATOS', 'id_estudiante' => $estudianteId, 'id_escuela' => $escuela, 'id_periodo' => $periodo, 'id_dimension' => $crit->id_dimension, 'estado' => 'Abierta'])
                    ->update(['estado' => 'Resuelta', 'resuelta_en' => $ahora, 'actualizado_en' => $ahora]);
            }

            $huellaDiag = hash('sha256', json_encode([
                $crit->id, $crit->version, $item['puntaje'], $item['nivel'], $item['obligatoriedad'],
            ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

            $prev = DB::table(NivelacionAutomatizacionService::DIAGNOSTICOS)
                ->where(['id_estudiante' => $estudianteId, 'id_criterio' => $crit->id])
                ->lockForUpdate()->first();

            if ($prev === null) {
                DB::table(NivelacionAutomatizacionService::DIAGNOSTICOS)->insert([
                    'id_estudiante' => $estudianteId,
                    'id_criterio' => $crit->id,
                    'id_perfil_revision' => $revisionId,
                    'puntaje' => $item['puntaje'],
                    'nivel' => $item['nivel'],
                    'obligatoriedad' => $item['obligatoriedad'],
                    'estado_ubicacion' => $item['estado_ubicacion'],
                    'huella' => $huellaDiag,
                    'version' => 1,
                ]);
            } elseif ($prev->huella !== $huellaDiag) {
                $hist = json_decode((string) $prev->historial_json, true, 512, JSON_THROW_ON_ERROR);
                $hist[] = [
                    'version' => (int) $prev->version,
                    'id_perfil_revision' => (int) $prev->id_perfil_revision,
                    'puntaje' => $prev->puntaje,
                    'nivel' => $prev->nivel,
                    'obligatoriedad' => $prev->obligatoriedad,
                    'estado_ubicacion' => $prev->estado_ubicacion,
                    'actualizado_en' => $prev->actualizado_en,
                ];
                DB::table(NivelacionAutomatizacionService::DIAGNOSTICOS)->where('id', $prev->id)->update([
                    'id_perfil_revision' => $revisionId,
                    'puntaje' => $item['puntaje'],
                    'nivel' => $item['nivel'],
                    'obligatoriedad' => $item['obligatoriedad'],
                    'estado_ubicacion' => $prev->id_participante !== null && $item['nivel'] !== 'ADECUADO'
                        ? 'INSCRITO'
                        : $item['estado_ubicacion'],
                    'huella' => $huellaDiag,
                    'version' => (int) $prev->version + 1,
                    'historial_json' => json_encode($hist, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                    'actualizado_en' => $ahora,
                ]);
            }
        }
    }

    private function ahora(): string
    {
        return now('America/Lima')->toIso8601String();
    }
}
