<?php

namespace App\Modules\SeguimientoEstudiante\Services\Sat;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\SincronizacionFuentes;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AvisoTutoriaService;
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
        private readonly ColaRecepcion $cola,
        private readonly SincronizacionFuentes $fuentes,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    /** @param array<string, mixed> $meta */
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
        array $meta = [],
    ): object {
        $fecha = CarbonImmutable::parse($observadoEn, 'America/Lima');
        $modo = in_array(($meta['modo_registro'] ?? 'MANUAL'), ['AUTOMATICA', 'MANUAL'], true)
            ? (string) ($meta['modo_registro'] ?? 'MANUAL')
            : 'MANUAL';
        $motivoRect = isset($meta['motivo_rectificacion']) ? trim((string) $meta['motivo_rectificacion']) : null;
        $refDoc = isset($meta['referencia_documento']) ? trim((string) $meta['referencia_documento']) : null;
        $corte = isset($meta['corte']) ? (string) $meta['corte'] : null;
        $revisionFuente = isset($meta['revision_fuente']) ? (string) $meta['revision_fuente'] : null;
        $origenCausa = isset($meta['origen_causa']) ? (string) $meta['origen_causa'] : null;
        $evidenciaExtra = is_array($meta['evidencia_json'] ?? null) ? $meta['evidencia_json'] : [];

        // Si una tanda automática reintenta con exactamente la misma revisión de fuente que ya fue
        // rectificada manualmente, conservar intacta la decisión manual sin fallar la tanda.
        $previo = DB::table(self::REGISTROS)->where(['id_estudiante' => $estudiante, 'id_periodo' => $periodo])->first();
        if ($modo === 'AUTOMATICA' && $previo !== null && ($previo->modo_registro ?? 'AUTOMATICA') === 'MANUAL'
            && $revisionFuente !== null && $previo->revision_fuente === $revisionFuente) {
            return $previo;
        }

        // Si llega una observación anterior a la vigente, conservar registro de la observación recibida
        // sin modificar el estado, versión ni huella vigentes antes de rechazarla.
        if ($previo !== null && CarbonImmutable::parse($previo->observado_en, 'America/Lima')->gt($fecha)) {
            $hist = json_decode((string) ($previo->historial_json ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
            $hist[] = [
                'tipo' => 'OBSERVACION_ANTERIOR_RECHAZADA',
                'observado_en' => $fecha->toIso8601String(),
                'fuente' => $fuente,
                'corte' => $corte,
                'revision_fuente' => $revisionFuente,
                'registrado_en' => now('America/Lima')->toIso8601String(),
            ];
            DB::table(self::REGISTROS)->where('id', $previo->id)->update([
                'historial_json' => json_encode($hist, JSON_THROW_ON_ERROR),
            ]);

            throw ValidationException::withMessages([
                'observado_en' => 'La observación de continuidad es anterior al último registro vigente.',
            ]);
        }

        $avisoCoordinador = null;

        $registro = DB::transaction(function () use (
            $escuela, $periodo, $estudiante, $fuenteCompleta, $sinCausaOficial, $causaOficial,
            $fecha, $fuente, $actor, $modo, $motivoRect, $refDoc, $corte, $revisionFuente,
            $origenCausa, $evidenciaExtra, $meta, &$avisoCoordinador,
        ): object {
            $this->longitudinal->exigirAbierto($estudiante);
            $actual = DB::table(self::REGISTROS)->where(['id_estudiante' => $estudiante, 'id_periodo' => $periodo])->lockForUpdate()->first();

            if ($actual !== null && CarbonImmutable::parse($actual->observado_en, 'America/Lima')->gt($fecha)) {
                throw ValidationException::withMessages([
                    'observado_en' => 'La observación de continuidad es anterior al último registro vigente.',
                ]);
            }

            if ($modo === 'AUTOMATICA' && $actual !== null && ($actual->modo_registro ?? 'AUTOMATICA') === 'MANUAL'
                && $revisionFuente !== null && $actual->revision_fuente === $revisionFuente) {
                return $actual;
            }

            $matriculado = array_key_exists('matriculado', $meta)
                ? (bool) $meta['matriculado']
                : $this->matriculas->estaMatriculadoEnPeriodo($escuela, $periodo, $estudiante);

            $estado = match (true) {
                $matriculado => 'MATRICULADO',
                ! $fuenteCompleta => 'POR_VERIFICAR',
                ! $sinCausaOficial => 'CAUSA_OFICIAL',
                default => 'NO_MATRICULADO',
            };

            if ($modo === 'MANUAL' && $actual !== null && $motivoRect !== null && $motivoRect !== '' && ($refDoc === null || $refDoc === '')) {
                throw ValidationException::withMessages(['referencia_documento' => 'La rectificación manual requiere referencia documental.']);
            }

            $payload = compact('estado', 'fuenteCompleta', 'sinCausaOficial', 'causaOficial', 'fuente', 'origenCausa', 'refDoc');
            $huella = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

            $claveCaso = 'CONT-'.$periodo;
            $caso = DB::table(ExpedienteLongitudinalService::CASOS)
                ->where(['id_estudiante' => $estudiante, 'clave' => $claveCaso])
                ->lockForUpdate()->first();

            if ($actual !== null && $actual->huella === $huella && $actual->estado === $estado
                && ($estado !== 'NO_MATRICULADO' || $caso !== null)) {
                return $actual;
            }

            $historial = $actual !== null
                ? json_decode((string) ($actual->historial_json ?? '[]'), true, 512, JSON_THROW_ON_ERROR)
                : [];
            if ($actual !== null) {
                $historial[] = [
                    'version' => (int) $actual->version,
                    'estado' => $actual->estado,
                    'modo_registro' => $actual->modo_registro ?? 'AUTOMATICA',
                    'observado_en' => $actual->observado_en,
                    'fuente' => $actual->fuente,
                    'causa_oficial' => $actual->causa_oficial,
                    'revision_fuente' => $actual->revision_fuente,
                    'huella' => $actual->huella,
                ];
            }

            $ahora = now('America/Lima')->toIso8601String();
            $valores = [
                'estado' => $estado,
                'fuente_completa' => $fuenteCompleta,
                'sin_causa_oficial' => $sinCausaOficial,
                'causa_oficial' => $causaOficial,
                'observado_en' => $fecha->toIso8601String(),
                'fuente' => $fuente,
                'huella' => $huella,
                'registrado_por' => $actor?->id,
                'registrado_en' => $ahora,
                'modo_registro' => $modo,
                'motivo_rectificacion' => $motivoRect !== '' ? $motivoRect : null,
                'referencia_documento' => $refDoc !== '' ? $refDoc : null,
                'corte' => $corte,
                'revision_fuente' => $revisionFuente,
                'origen_causa' => $origenCausa,
                'evidencia_json' => json_encode($evidenciaExtra, JSON_THROW_ON_ERROR),
                'historial_json' => json_encode($historial, JSON_THROW_ON_ERROR),
            ];

            if ($actual === null) {
                DB::table(self::REGISTROS)->insert(['id_estudiante' => $estudiante, 'id_periodo' => $periodo, 'version' => 1] + $valores);
            } else {
                DB::table(self::REGISTROS)->where('id', $actual->id)->update(['version' => (int) $actual->version + 1] + $valores);
            }

            if ($estado === 'NO_MATRICULADO') {
                $detalleCaso = json_encode([
                    'fuente' => $fuente,
                    'corte' => $corte,
                    'revision_fuente' => $revisionFuente,
                    'huella' => $huella,
                ], JSON_THROW_ON_ERROR);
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
                        'actualizado_en' => $ahora,
                    ]);
                } elseif ($caso->estado !== 'Cerrado') {
                    $nuevoEstadoCaso = $caso->estado === 'Monitoreado' ? 'Revisión requerida' : $caso->estado;
                    DB::table(ExpedienteLongitudinalService::CASOS)->where('id', $caso->id)->update([
                        'estado' => $nuevoEstadoCaso,
                        'detalle' => $detalleCaso,
                        'actualizado_en' => $ahora,
                    ]);

                    if ($caso->estado === 'Monitoreado') {
                        $coord = DB::table('seguimiento_estudiante.coordinacion_ambito')
                            ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])
                            ->value('id_persona');
                        if ($coord !== null) {
                            $avisoCoordinador = [
                                (int) $coord,
                                "El caso de continuidad {$claveCaso} pasó a revisión requerida por nueva ausencia oficial acreditada.",
                            ];
                        }
                    }
                }

                $this->longitudinal->registrarEvento($estudiante, "continuidad|{$periodo}|{$huella}", [
                    'estado' => $estado, 'caso' => $claveCaso, 'corte' => $corte,
                ]);
            } elseif ($caso !== null && $caso->estado !== 'Cerrado') {
                $nuevoEstadoCaso = in_array($estado, ['MATRICULADO', 'CAUSA_OFICIAL'], true) ? 'Monitoreado' : 'Revisión requerida';
                if ($caso->estado !== $nuevoEstadoCaso) {
                    DB::table(ExpedienteLongitudinalService::CASOS)->where('id', $caso->id)->update([
                        'estado' => $nuevoEstadoCaso,
                        'actualizado_en' => $ahora,
                    ]);
                }
            }

            if ($estado === 'CAUSA_OFICIAL') {
                $this->longitudinal->registrarEvento($estudiante, "continuidad|{$periodo}|{$huella}", [
                    'estado' => $estado,
                    'causa' => $causaOficial,
                    'origen' => $origenCausa,
                    'referencia' => $refDoc,
                ]);
            }

            return DB::table(self::REGISTROS)->where(['id_estudiante' => $estudiante, 'id_periodo' => $periodo])->first();
        });

        if ($avisoCoordinador !== null) {
            $this->avisos->avisar($avisoCoordinador[0], $avisoCoordinador[1]);
        }

        return $registro;
    }

    /**
     * Consulta el contrato oficial al corte y encola una tanda recuperable de continuidad.
     *
     * @return array{id_lote:?int,version:?int,padron:array<string,mixed>,estudiantes:int}
     */
    public function despacharTanda(int $escuela, int $periodo, string $corte, ?User $actor = null): array
    {
        $padron = $this->matriculas->padronCorteContinuidad($escuela, $periodo, $corte, 'GestionMatriculas');

        if ($padron['fuente_disponible'] && $padron['fuente_completa']) {
            $this->fuentes->registrarExito(
                fuente: 'continuidad_matriculas',
                escuela: $escuela,
                periodo: $periodo,
                origen: $padron['referencia'],
                version: $padron['revision'],
                fechaCorte: $corte,
                detalle: json_encode($padron['cobertura'], JSON_THROW_ON_ERROR),
            );
        } else {
            $this->fuentes->registrarFallo(
                fuente: 'continuidad_matriculas',
                escuela: $escuela,
                periodo: $periodo,
                origen: $padron['referencia'],
                detalle: (string) ($padron['motivo_incompleto'] ?? 'Fuente de continuidad incompleta o indisponible.'),
            );
        }

        $estudiantesPadron = $padron['activos_padron'] ?? [];
        if ($estudiantesPadron === []) {
            $estudiantesPadron = DB::table('core.estudiante')
                ->where(['id_escuela' => $escuela, 'estado' => 'Activo'])
                ->pluck('id_estudiante')
                ->map(fn ($id) => (int) $id)
                ->all();
        }
        $previosPeriodo = DB::table(self::REGISTROS.' as c')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->where('e.id_escuela', $escuela)
            ->where('c.id_periodo', $periodo)
            ->pluck('c.id_estudiante')
            ->map(fn ($id) => (int) $id)
            ->all();

        $universo = array_values(array_unique(array_merge($estudiantesPadron, $previosPeriodo, $padron['matriculados'] ?? [])));
        sort($universo);

        $loteInfo = $this->cola->encolarContinuidad($escuela, $periodo, $corte, $universo, $padron, $actor?->getKey());

        return [
            'id_lote' => $loteInfo['id_lote'] ?? null,
            'version' => $loteInfo['version'] ?? null,
            'padron' => $padron,
            'estudiantes' => count($universo),
        ];
    }

    /** Procesa un estudiante individual dentro de una tanda encolada de continuidad. */
    public function procesarDeTanda(int $escuela, int $periodo, int $estudiante, int $idLote, int $version): void
    {
        $rev = DB::table('seguimiento_estudiante.recepcion_revision')
            ->where(['id_lote' => $idLote, 'version' => $version])
            ->first(['fecha_corte', 'resultado', 'id_usuario']);

        if ($rev === null) {
            return;
        }

        $expediente = DB::table(ExpedienteLongitudinalService::TABLA)->where('id_estudiante', $estudiante)->first(['ciclo']);
        if ($expediente !== null && $expediente->ciclo === 'CERRADO') {
            return;
        }

        $datos = json_decode((string) $rev->resultado, true, 512, JSON_THROW_ON_ERROR);
        $padron = $datos['padron'] ?? [];
        $corte = (string) ($padron['corte'] ?? $rev->fecha_corte);
        $fuenteCompleta = (bool) ($padron['fuente_disponible'] ?? false)
            && (bool) ($padron['fuente_completa'] ?? false)
            && (bool) ($padron['fuente_causas_completa'] ?? false);

        $matriculados = array_map('intval', $padron['matriculados'] ?? []);
        $matriculado = in_array($estudiante, $matriculados, true);

        $causas = $padron['causas_oficiales'] ?? [];
        $causaInfo = $causas[(string) $estudiante] ?? $causas[$estudiante] ?? null;
        $sinCausa = $causaInfo === null;

        $actor = $rev->id_usuario !== null ? User::query()->find((int) $rev->id_usuario) : null;

        $observadoTanda = CarbonImmutable::now('America/Lima')
            ->min(CarbonImmutable::parse($corte.' 23:59:59', 'America/Lima'))
            ->toIso8601String();

        $this->registrar(
            escuela: $escuela,
            periodo: $periodo,
            estudiante: $estudiante,
            fuenteCompleta: $fuenteCompleta,
            sinCausaOficial: $sinCausa,
            causaOficial: $causaInfo !== null
                ? ($causaInfo['referencia'].' · '.$causaInfo['detalle'])
                : ($fuenteCompleta ? null : ($padron['motivo_incompleto'] ?? 'Fuente incompleta o indisponible')),
            observadoEn: $observadoTanda,
            fuente: (string) ($padron['referencia'] ?? 'GestionMatriculas'),
            actor: $actor,
            meta: [
                'modo_registro' => 'AUTOMATICA',
                'matriculado' => $matriculado,
                'corte' => $corte,
                'revision_fuente' => (string) ($padron['revision'] ?? ''),
                'origen_causa' => $causaInfo['origen'] ?? null,
                'referencia_documento' => $causaInfo['referencia'] ?? null,
                'evidencia_json' => [
                    'id_lote' => $idLote,
                    'version_lote' => $version,
                    'cobertura' => $padron['cobertura'] ?? [],
                    'fuente_disponible' => $padron['fuente_disponible'] ?? false,
                    'fuente_completa' => $padron['fuente_completa'] ?? false,
                    'fuente_causas_completa' => $padron['fuente_causas_completa'] ?? false,
                    'motivo_incompleto' => $padron['motivo_incompleto'] ?? null,
                ],
            ],
        );
    }
}
