<?php

namespace App\Modules\SeguimientoEstudiante\Services\Nivelacion;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AvisoTutoriaService;
use App\Shared\Services\Integraciones\AdmisionYAulaParaNivelacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recepción oficial trazable de calificaciones de Nivelación, cálculo de eficacia y cierre F3.
 * No captura ni exige asistencia manual porque no existe integración con Aula Virtual.
 */
final class ResultadosYCierreNivelacionService
{
    public const ENTREGAS = 'seguimiento_estudiante.nivelacion_resultado_entrega';

    public const CALIFICACIONES = 'seguimiento_estudiante.nivelacion_calificacion';

    public function __construct(
        private readonly AdmisionYAulaParaNivelacion $integracion,
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    /** @param array<string, mixed> $datos */
    public function recibirEvaluacion(User $actor, int $programaId, array $datos, ?int $escuelaEsperada = null, ?int $periodoEsperado = null): object
    {
        $procedencia = $this->integracion->validarProcedencia($datos, 'F3');

        return DB::transaction(function () use ($actor, $programaId, $datos, $procedencia, $escuelaEsperada, $periodoEsperado): object {
            $programa = DB::table(NivelacionAutomatizacionService::PROGRAMAS)->where('id_programa', $programaId)->lockForUpdate()->first();
            throw_if(
                $programa === null
                || ($escuelaEsperada !== null && (int) $programa->id_escuela !== $escuelaEsperada)
                || ($periodoEsperado !== null && (int) $programa->id_periodo !== $periodoEsperado),
                ModelNotFoundException::class,
            );

            if ($programa->publicado_en === null || ! in_array($programa->estado, ['Publicado', 'En ejecución', 'Finalizado', 'PUBLICADO', 'EN_EJECUCION', 'FINALIZADO'], true)) {
                throw ValidationException::withMessages(['programa' => 'Solo se reciben resultados oficiales en programas publicados.']);
            }

            $participante = DB::table(NivelacionAutomatizacionService::PARTICIPANTES.' as p')
                ->join(NivelacionAutomatizacionService::GRUPOS.' as g', 'g.id_grupo', '=', 'p.id_grupo')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 'p.id_estudiante')
                ->where('g.id_programa', $programaId)
                ->when(isset($datos['id_participante']), fn ($q) => $q->where('p.id_participante', (int) $datos['id_participante']))
                ->when(! isset($datos['id_participante']) && isset($datos['codigo_estudiante']), fn ($q) => $q->where('e.codigo_universitario', (string) $datos['codigo_estudiante']))
                ->first(['p.id_participante', 'p.id_grupo', 'p.id_estudiante', 'e.id_persona']);
            throw_if($participante === null, ModelNotFoundException::class);

            $criterio = DB::table(NivelacionAutomatizacionService::CRITERIOS_EVAL)
                ->where('id_programa', $programaId)
                ->when(isset($datos['id_criterio']), fn ($q) => $q->where('id_criterio', (int) $datos['id_criterio']))
                ->when(! isset($datos['id_criterio']) && isset($datos['criterio']), fn ($q) => $q->where('nombre', (string) $datos['criterio']))
                ->first();
            throw_if($criterio === null, ModelNotFoundException::class);

            $notaIni = isset($datos['nota_inicial']) && $datos['nota_inicial'] !== '' ? (float) $datos['nota_inicial'] : null;
            $notaFin = isset($datos['nota_final']) && $datos['nota_final'] !== '' ? (float) $datos['nota_final'] : null;
            foreach (['nota_inicial' => $notaIni, 'nota_final' => $notaFin] as $campo => $valor) {
                if ($valor !== null && ($valor < (float) $programa->escala_min || $valor > (float) $programa->escala_max)) {
                    throw ValidationException::withMessages([$campo => 'La calificación está fuera de la escala del programa.']);
                }
            }

            $observado = CarbonImmutable::parse($procedencia['observado_en']);
            $ultima = DB::table(self::ENTREGAS)
                ->where(['id_participante' => $participante->id_participante, 'id_criterio' => $criterio->id_criterio])
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            $huella = hash('sha256', json_encode([
                'nota_inicial' => $notaIni,
                'nota_final' => $notaFin,
                'fuente' => $procedencia['fuente'],
                'referencia' => $procedencia['referencia'],
                'observado_en' => $procedencia['observado_en'],
            ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

            if ($ultima !== null && $ultima->huella === $huella) {
                return $ultima;
            }

            if ($ultima !== null) {
                $ultimoObs = CarbonImmutable::parse($ultima->observado_en);
                if ($observado->lt($ultimoObs)) {
                    throw ValidationException::withMessages(['observado_en' => 'La entrega oficial es anterior a la ya procesada.']);
                }
                if ($ultima->fuente === $procedencia['fuente'] && $ultima->referencia === $procedencia['referencia'] && $observado->eq($ultimoObs)) {
                    throw ValidationException::withMessages(['referencia' => 'La misma referencia contiene calificaciones distintas. Registra nueva referencia o fecha.']);
                }
            }

            $version = ($ultima?->version ?? 0) + 1;
            $clave = $datos['clave_entrega'] ?? (string) Str::uuid();

            if ($notaFin === null) {
                // Conservar calificación publicada previa sin sobrescribirla con una ausencia.
                $entregaId = (int) DB::table(self::ENTREGAS)->insertGetId([
                    'clave_entrega' => $clave,
                    'id_programa' => $programaId,
                    'id_grupo' => $participante->id_grupo,
                    'id_participante' => $participante->id_participante,
                    'id_criterio' => $criterio->id_criterio,
                    'version' => $version,
                    'nota_inicial' => $notaIni,
                    'nota_final' => null,
                    'clasificacion' => null,
                    'fuente' => $procedencia['fuente'],
                    'referencia' => $procedencia['referencia'],
                    'observado_en' => $procedencia['observado_en'],
                    'valido_hasta' => $procedencia['valido_hasta'],
                    'huella' => $huella,
                    'recomendacion' => 'Evaluación final pendiente de entrega oficial.',
                    'estado' => 'Incompleta',
                    'registrado_por' => $actor->getKey(),
                ]);

                DB::table(PerfilIngresoF1Service::INCIDENCIAS)->insert([
                    'tipo' => 'F3_EVALUACION',
                    'id_estudiante' => $participante->id_estudiante,
                    'id_escuela' => $programa->id_escuela,
                    'id_periodo' => $programa->id_periodo,
                    'id_dimension' => $programa->id_dimension,
                    'id_programa' => $programaId,
                    'id_grupo' => $participante->id_grupo,
                    'codigo_error' => 'EVALUACION_FINAL_NO_RECIBIDA',
                    'estado' => 'Abierta',
                    'fuente' => $procedencia['fuente'],
                    'referencia' => $procedencia['referencia'],
                    'detalle' => "Falta calificación oficial final en {$criterio->nombre}.",
                ]);

                return DB::table(self::ENTREGAS)->where('id', $entregaId)->first();
            }

            $clasificacion = $notaFin >= (float) $programa->umbral_aprobatorio
                ? 'ADECUADO'
                : ($notaFin >= ((float) $programa->umbral_aprobatorio * 0.7) ? 'INTERMEDIO' : 'BAJO');
            $recomendacion = $clasificacion === 'ADECUADO'
                ? 'Necesidad de nivelación superada según criterio oficial del programa.'
                : 'Necesidad pendiente: reforzar mediante acompañamiento tutorial o consejería.';

            $entregaId = (int) DB::table(self::ENTREGAS)->insertGetId([
                'clave_entrega' => $clave,
                'id_programa' => $programaId,
                'id_grupo' => $participante->id_grupo,
                'id_participante' => $participante->id_participante,
                'id_criterio' => $criterio->id_criterio,
                'version' => $version,
                'nota_inicial' => $notaIni,
                'nota_final' => $notaFin,
                'clasificacion' => $clasificacion,
                'fuente' => $procedencia['fuente'],
                'referencia' => $procedencia['referencia'],
                'observado_en' => $procedencia['observado_en'],
                'valido_hasta' => $procedencia['valido_hasta'],
                'huella' => $huella,
                'recomendacion' => $recomendacion,
                'estado' => 'Procesada',
                'registrado_por' => $actor->getKey(),
            ]);

            $ahora = $this->ahora();
            DB::table(self::CALIFICACIONES)->upsert(
                [[
                    'id_participante' => $participante->id_participante,
                    'id_criterio' => $criterio->id_criterio,
                    'nota' => $notaFin,
                    'publicada_en' => $ahora,
                ]],
                ['id_participante', 'id_criterio'],
                ['nota', 'publicada_en'],
            );

            DB::table(PerfilIngresoF1Service::INCIDENCIAS)
                ->where([
                    'tipo' => 'F3_EVALUACION',
                    'id_estudiante' => $participante->id_estudiante,
                    'id_programa' => $programaId,
                    'estado' => 'Abierta',
                ])
                ->update(['estado' => 'Resuelta', 'resuelta_en' => $ahora, 'actualizado_en' => $ahora]);

            return DB::table(self::ENTREGAS)->where('id', $entregaId)->first();
        });
    }

    /** @return array{procesadas:int,incompletas:int} */
    public function importarCsv(User $actor, int $programaId, string $csv, array $procedenciaInput, ?int $escuelaEsperada = null, ?int $periodoEsperado = null): array
    {
        $filas = $this->integracion->parsearCsvResultados($csv);
        $procesadas = 0;
        $incompletas = 0;
        foreach ($filas as $fila) {
            $ent = $this->recibirEvaluacion($actor, $programaId, $procedenciaInput + $fila, $escuelaEsperada, $periodoEsperado);
            if ($ent->estado === 'Incompleta') {
                $incompletas++;
            } else {
                $procesadas++;
            }
        }

        return compact('procesadas', 'incompletas');
    }

    public function evaluarEficacia(int $programaId): array
    {
        $programa = DB::table(NivelacionAutomatizacionService::PROGRAMAS)->where('id_programa', $programaId)->first();
        throw_if($programa === null, ModelNotFoundException::class);

        $criterios = DB::table(NivelacionAutomatizacionService::CRITERIOS_EVAL)->where('id_programa', $programaId)->get();
        $participantes = DB::table(NivelacionAutomatizacionService::PARTICIPANTES.' as p')
            ->join(NivelacionAutomatizacionService::GRUPOS.' as g', 'g.id_grupo', '=', 'p.id_grupo')
            ->where('g.id_programa', $programaId)
            ->get(['p.id_participante', 'p.id_estudiante']);

        $total = $participantes->count();
        $completos = 0;
        $adecuados = 0;
        $incidencias = DB::table(PerfilIngresoF1Service::INCIDENCIAS)
            ->where(['tipo' => 'F3_EVALUACION', 'id_programa' => $programaId, 'estado' => 'Abierta'])
            ->pluck('id_estudiante')
            ->flip();

        $pesoTotal = max((float) $criterios->sum('peso'), 1.0);
        foreach ($participantes as $part) {
            if ($incidencias->has($part->id_estudiante)) {
                continue;
            }
            $notas = DB::table(self::CALIFICACIONES)
                ->where('id_participante', $part->id_participante)
                ->whereNotNull('publicada_en')
                ->pluck('nota', 'id_criterio');

            if ($criterios->isEmpty() || $notas->count() < $criterios->count()) {
                continue;
            }
            $completos++;
            $ponderado = 0.0;
            foreach ($criterios as $c) {
                $ponderado += ((float) ($notas->get($c->id_criterio) ?? 0)) * ((float) $c->peso) / $pesoTotal;
            }
            if ($ponderado >= (float) $programa->umbral_aprobatorio) {
                $adecuados++;
            }
        }

        $porcentaje = $total > 0 ? round(100.0 * $adecuados / $total, 2) : null;
        $meta = $programa->meta_eficacia !== null ? (float) $programa->meta_eficacia : null;
        $estado = ($total === 0 || $completos < $total)
            ? 'PENDIENTE_EVALUACION'
            : ($meta === null ? 'PENDIENTE_META' : ($porcentaje >= $meta ? 'META_ALCANZADA' : 'META_NO_ALCANZADA'));

        return [
            'participantes' => $total,
            'evaluados_completos' => $completos,
            'pendientes' => $total - $completos,
            'adecuados' => $adecuados,
            'porcentaje_eficacia' => $porcentaje,
            'meta_eficacia' => $meta,
            'estado' => $estado,
        ];
    }

    /** @param array<string, string> $narrativa */
    public function publicarCierreF3(User $actor, int $personaCoordinador, int $programaId, array $narrativa = [], ?int $escuelaEsperada = null, ?int $periodoEsperado = null): array
    {
        return DB::transaction(function () use ($actor, $personaCoordinador, $programaId, $narrativa, $escuelaEsperada, $periodoEsperado): array {
            $programa = DB::table(NivelacionAutomatizacionService::PROGRAMAS)->where('id_programa', $programaId)->lockForUpdate()->first();
            throw_if(
                $programa === null
                || ($escuelaEsperada !== null && (int) $programa->id_escuela !== $escuelaEsperada)
                || ($periodoEsperado !== null && (int) $programa->id_periodo !== $periodoEsperado),
                ModelNotFoundException::class,
            );

            $ambito = $this->asignaciones->ambitos($personaCoordinador)
                ->where(['ambito.id_escuela' => $programa->id_escuela, 'ambito.id_periodo' => $programa->id_periodo])->exists();
            throw_if(! $ambito, ModelNotFoundException::class);

            if ($programa->publicado_en === null) {
                throw ValidationException::withMessages(['cierre' => 'El programa debe estar publicado antes de cerrar el F3.']);
            }

            $eficacia = $this->evaluarEficacia($programaId);
            if ($eficacia['estado'] === 'PENDIENTE_EVALUACION') {
                throw ValidationException::withMessages(['cierre' => "No es posible emitir F3: faltan evaluaciones oficiales de {$eficacia['pendientes']} participante(s)."]);
            }

            $historial = json_decode((string) ($programa->cierres_historial_json ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
            if ($programa->cierre_publicado_en !== null && (int) $programa->version_cierre > 0) {
                $historial[] = [
                    'version' => (int) $programa->version_cierre,
                    'cierre_publicado_en' => $programa->cierre_publicado_en,
                    'cierre_publicado_por' => $programa->cierre_publicado_por,
                    'eficacia' => $programa->eficacia_json !== null ? json_decode((string) $programa->eficacia_json, true, 512, JSON_THROW_ON_ERROR) : null,
                    'documento_cierre' => $programa->documento_cierre !== null ? json_decode((string) $programa->documento_cierre, true, 512, JSON_THROW_ON_ERROR) : null,
                ];
            }

            $docCierre = [
                'contexto' => $narrativa['contexto'] ?? "Cierre de nivelación {$programa->nombre}.",
                'metodologia' => $narrativa['metodologia'] ?? 'Evaluación oficial consolidada por criterios ponderados sin asistencia manual.',
                'ejecucion' => $narrativa['ejecucion'] ?? "Participantes evaluados: {$eficacia['evaluados_completos']} de {$eficacia['participantes']}.",
                'logros' => $narrativa['logros'] ?? "Participantes en nivel ADECUADO: {$eficacia['adecuados']} ({$eficacia['porcentaje_eficacia']}%).",
                'analisis' => $narrativa['analisis'] ?? "Meta configurada: {$eficacia['meta_eficacia']}% ({$eficacia['estado']}).",
                'conclusiones' => $narrativa['conclusiones'] ?? 'Resultados oficiales reconciliados e informe F3 listo para difusión.',
                'recomendaciones' => $narrativa['recomendaciones'] ?? 'Mantener monitoreo tutorial para participantes con necesidad pendiente.',
                'referencia' => $narrativa['referencia'] ?? 'F3-NIV-'.$programaId.'-V'.((int) $programa->version_cierre + 1),
            ];

            $ahora = $this->ahora();
            DB::table(NivelacionAutomatizacionService::PROGRAMAS)->where('id_programa', $programaId)->update([
                'documento_cierre' => json_encode($docCierre, JSON_THROW_ON_ERROR),
                'eficacia_json' => json_encode($eficacia, JSON_THROW_ON_ERROR),
                'cierres_historial_json' => json_encode($historial, JSON_THROW_ON_ERROR),
                'version_cierre' => (int) $programa->version_cierre + 1,
                'cierre_publicado_en' => $ahora,
                'cierre_publicado_por' => $actor->getKey(),
                'estado' => 'Finalizado',
            ]);

            $partIds = DB::table(NivelacionAutomatizacionService::PARTICIPANTES.' as p')
                ->join(NivelacionAutomatizacionService::GRUPOS.' as g', 'g.id_grupo', '=', 'p.id_grupo')
                ->where('g.id_programa', $programaId)
                ->pluck('p.id_participante');

            if ($partIds->isNotEmpty()) {
                DB::table(NivelacionAutomatizacionService::PARTICIPANTES)
                    ->whereIn('id_participante', $partIds)
                    ->update(['estado' => 'Finalizado', 'finalizado_en' => $ahora]);
            }

            $personasEst = DB::table(NivelacionAutomatizacionService::PARTICIPANTES.' as p')
                ->join(NivelacionAutomatizacionService::GRUPOS.' as g', 'g.id_grupo', '=', 'p.id_grupo')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 'p.id_estudiante')
                ->where('g.id_programa', $programaId)
                ->pluck('e.id_persona');
            foreach ($personasEst as $personaEst) {
                $this->avisos->avisar((int) $personaEst, "Se publicaron los resultados y cierre F3 del programa {$programa->nombre}.");
            }

            return ['eficacia' => $eficacia, 'documento_cierre' => $docCierre];
        });
    }

    private function ahora(): string
    {
        return now('America/Lima')->toIso8601String();
    }
}
