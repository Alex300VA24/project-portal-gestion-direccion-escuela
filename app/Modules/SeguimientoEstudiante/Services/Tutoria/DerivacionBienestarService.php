<?php

namespace App\Modules\SeguimientoEstudiante\Services\Tutoria;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Shared\Services\Integraciones\BienestarParaSeguimiento;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class DerivacionBienestarService
{
    public const TABLA = 'seguimiento_estudiante.derivacion_f6';

    public function __construct(
        private readonly BienestarParaSeguimiento $bienestar,
        private readonly AvisoTutoriaService $avisos,
        private readonly ExpedientePolicy $policy,
        private readonly ExpedienteLongitudinalService $longitudinal,
    ) {}

    public function remitir(
        User $actor,
        int $personaActor,
        int $estudianteId,
        int $atencionId,
        string $claveEnvio,
        string $areaDestino,
        string $motivo,
        string $resumenAcademico,
    ): object {
        return DB::transaction(function () use ($actor, $personaActor, $estudianteId, $atencionId, $claveEnvio, $areaDestino, $motivo, $resumenAcademico): object {
            $existente = DB::table(self::TABLA)->where('clave_envio', $claveEnvio)->lockForUpdate()->first();
            if ($existente !== null) {
                throw_if((int) $existente->id_estudiante !== $estudianteId, ModelNotFoundException::class);
                $this->policy->exigirTutorVigente($personaActor, $estudianteId, (int) $existente->id_periodo);
                if ($existente->estado !== 'Pendiente entrega') {
                    return $existente;
                }
            }

            $atencion = DB::table('seguimiento_estudiante.atencion as a')
                ->join('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
                ->leftJoin('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
                ->where('a.id_atencion', $atencionId)
                ->where('ta.id_estudiante', $estudianteId)
                ->where(fn ($q) => $q->whereNull('s.id_estudiante')->orWhere('s.id_estudiante', $estudianteId))
                ->lock('for update of a')
                ->first(['a.id_atencion', 'ta.id_docente', 'ta.id_estudiante', 'ta.id_periodo', 's.id_periodo as sol_periodo']);
            throw_if($atencion === null, ModelNotFoundException::class);

            $periodoId = (int) ($atencion->sol_periodo ?? $atencion->id_periodo);
            $contexto = $this->policy->exigirTutorVigente($personaActor, $estudianteId, $periodoId);
            if ((int) $atencion->id_docente !== (int) $contexto->id_docente) {
                throw new AuthorizationException('La atención indicada no corresponde al tutor vigente.');
            }
            $this->longitudinal->exigirAbierto($estudianteId);

            $plazoDias = (int) (DB::table(AsignacionAutomaticaService::CONFIG)
                ->where(['id_escuela' => $contexto->id_escuela, 'id_periodo' => $periodoId])
                ->value('plazo_derivacion_dias') ?? 15);

            $ahora = CarbonImmutable::now('America/Lima');
            $fechaLimite = $ahora->addDays($plazoDias)->toDateString();

            $idCasoBienestar = null;
            $estado = 'Remitida';
            try {
                $idCasoBienestar = $this->bienestar->remitirCasoAcademico(
                    $estudianteId,
                    $personaActor,
                    $areaDestino,
                    $resumenAcademico,
                );
            } catch (Throwable $error) {
                report($error);
                $estado = 'Pendiente entrega';
            }

            if ($existente === null) {
                $id = (int) DB::table(self::TABLA)->insertGetId([
                    'clave_envio' => $claveEnvio,
                    'id_atencion' => $atencion->id_atencion,
                    'id_estudiante' => $estudianteId,
                    'id_escuela' => $contexto->id_escuela,
                    'id_periodo' => $periodoId,
                    'id_caso_bienestar' => $idCasoBienestar,
                    'area_destino' => $areaDestino,
                    'motivo' => $motivo,
                    'resumen_academico' => $resumenAcademico,
                    'fecha_remision' => $ahora->toIso8601String(),
                    'fecha_limite' => $fechaLimite,
                    'estado' => $estado,
                    'registrado_por' => $actor->id,
                    'actualizado_en' => $ahora->toIso8601String(),
                ]);
            } else {
                $id = (int) $existente->id;
                DB::table(self::TABLA)->where('id', $id)->update([
                    'id_caso_bienestar' => $idCasoBienestar,
                    'estado' => $estado,
                    'actualizado_en' => $ahora->toIso8601String(),
                ]);
            }

            if ($idCasoBienestar !== null) {
                $existeLegado = DB::table('seguimiento_estudiante.atencion_derivacion')
                    ->where(['id_atencion' => $atencion->id_atencion, 'id_caso_bienestar' => $idCasoBienestar])
                    ->exists();
                if (! $existeLegado) {
                    DB::table('seguimiento_estudiante.atencion_derivacion')->insert([
                        'id_atencion' => $atencion->id_atencion,
                        'area_destino' => $areaDestino,
                        'motivo' => $motivo,
                        'id_caso_bienestar' => $idCasoBienestar,
                        'derivado_en' => $ahora->toIso8601String(),
                    ]);
                }
            }

            return DB::table(self::TABLA)->where('id', $id)->first();
        });
    }

    public function registrarContrarreferencia(
        User $actor,
        int $personaActor,
        int $estudianteId,
        int $derivacionId,
        string $fechaRespuesta,
        string $recomendaciones,
    ): void {
        $coordinador = DB::transaction(function () use ($actor, $personaActor, $estudianteId, $derivacionId, $fechaRespuesta, $recomendaciones): ?int {
            $derivacion = $this->derivacionAutorizada($personaActor, $estudianteId, $derivacionId);

            if ($derivacion->estado === 'Pendiente entrega') {
                throw ValidationException::withMessages(['estado' => 'La derivación aún no fue entregada a Bienestar.']);
            }
            if (in_array($derivacion->estado, ['Contrarreferida', 'Cerrada sin respuesta'], true)) {
                throw ValidationException::withMessages(['estado' => 'La derivación ya fue resuelta.']);
            }

            $fechaResp = CarbonImmutable::parse($fechaRespuesta, 'America/Lima');
            $fechaRem = CarbonImmutable::parse($derivacion->fecha_remision, 'America/Lima');
            if ($fechaResp->lt($fechaRem->startOfDay())) {
                throw ValidationException::withMessages(['fecha_contrarreferencia' => 'La fecha de respuesta no puede ser anterior a la remisión.']);
            }

            $ahora = CarbonImmutable::now('America/Lima')->toIso8601String();
            DB::table(self::TABLA)->where('id', $derivacionId)->update([
                'estado' => 'Contrarreferida',
                'fecha_contrarreferencia' => $fechaResp->toIso8601String(),
                'recomendaciones' => $recomendaciones,
                'origen_respuesta' => 'MANUAL',
                'contrarreferencia_registrada_por' => $actor->id,
                'contrarreferencia_registrada_en' => $ahora,
                'actualizado_en' => $ahora,
            ]);

            $coordinador = DB::table('seguimiento_estudiante.coordinacion_ambito')
                ->where(['id_escuela' => $derivacion->id_escuela, 'id_periodo' => $derivacion->id_periodo])
                ->value('id_persona');

            return $coordinador !== null ? (int) $coordinador : null;
        });

        if ($coordinador !== null) {
            $this->avisos->avisar($coordinador, 'Se recibió contrarreferencia F6-B para seguimiento académico.');
        }
    }

    public function sincronizarDesdeBienestar(User $actor, int $personaActor, int $estudianteId, int $derivacionId): bool
    {
        [$sincronizada, $coordinador] = DB::transaction(function () use ($actor, $personaActor, $estudianteId, $derivacionId): array {
            $derivacion = $this->derivacionAutorizada($personaActor, $estudianteId, $derivacionId);

            if ($derivacion->estado === 'Contrarreferida' && $derivacion->origen_respuesta === 'BIENESTAR') {
                return [false, null];
            }
            if (in_array($derivacion->estado, ['Contrarreferida', 'Cerrada sin respuesta'], true) || $derivacion->id_caso_bienestar === null) {
                return [false, null];
            }

            $respuesta = $this->bienestar->respuestaCasoCerrado((int) $derivacion->id_caso_bienestar, $estudianteId);
            if ($respuesta === null) {
                return [false, null];
            }

            $fechaRem = CarbonImmutable::parse($derivacion->fecha_remision, 'America/Lima');
            $fechaResp = CarbonImmutable::parse($respuesta['fecha_respuesta'], 'America/Lima');
            if ($fechaResp->lt($fechaRem)) {
                $fechaResp = $fechaRem;
            }

            $ahora = CarbonImmutable::now('America/Lima')->toIso8601String();
            DB::table(self::TABLA)->where('id', $derivacionId)->update([
                'estado' => 'Contrarreferida',
                'fecha_contrarreferencia' => $fechaResp->toIso8601String(),
                'recomendaciones' => $respuesta['recomendaciones'],
                'origen_respuesta' => 'BIENESTAR',
                'emisor_bienestar_usuario_id' => $respuesta['emisor_usuario_id'],
                'contrarreferencia_registrada_por' => $actor->id,
                'contrarreferencia_registrada_en' => $ahora,
                'actualizado_en' => $ahora,
            ]);

            $coordinador = DB::table('seguimiento_estudiante.coordinacion_ambito')
                ->where(['id_escuela' => $derivacion->id_escuela, 'id_periodo' => $derivacion->id_periodo])
                ->value('id_persona');

            return [true, $coordinador !== null ? (int) $coordinador : null];
        });

        if ($sincronizada && $coordinador !== null) {
            $this->avisos->avisar($coordinador, 'Se recibió contrarreferencia F6-B automática desde Bienestar.');
        }

        return $sincronizada;
    }

    public function cerrarSinRespuesta(User $actor, int $personaActor, int $estudianteId, int $derivacionId, string $motivoCierre): void
    {
        DB::transaction(function () use ($actor, $personaActor, $estudianteId, $derivacionId, $motivoCierre): void {
            $derivacion = $this->derivacionAutorizada($personaActor, $estudianteId, $derivacionId);

            if ($derivacion->estado === 'Cerrada sin respuesta' && $derivacion->motivo_cierre === $motivoCierre) {
                return;
            }
            if ($derivacion->estado === 'Contrarreferida') {
                throw ValidationException::withMessages(['estado' => 'La derivación ya cuenta con contrarreferencia F6-B.']);
            }
            if ($derivacion->estado === 'Cerrada sin respuesta') {
                throw ValidationException::withMessages(['estado' => 'La derivación ya fue cerrada sin respuesta.']);
            }

            $ahora = CarbonImmutable::now('America/Lima')->toIso8601String();
            DB::table(self::TABLA)->where('id', $derivacionId)->update([
                'estado' => 'Cerrada sin respuesta',
                'motivo_cierre' => $motivoCierre,
                'origen_respuesta' => 'MANUAL',
                'cerrado_por' => $actor->id,
                'cerrado_en' => $ahora,
                'actualizado_en' => $ahora,
            ]);
        });
    }

    public function marcarVencidas(): int
    {
        $hoy = now('America/Lima')->toDateString();
        $vencidas = DB::table(self::TABLA)
            ->where('estado', 'Remitida')
            ->where('fecha_limite', '<', $hoy)
            ->get(['id', 'id_escuela', 'id_periodo']);

        $conteo = 0;
        $ahora = CarbonImmutable::now('America/Lima')->toIso8601String();
        foreach ($vencidas as $fila) {
            $coordinadorPersona = DB::transaction(function () use ($fila, $ahora): ?int {
                $locked = DB::table(self::TABLA)->where('id', $fila->id)->where('estado', 'Remitida')->lockForUpdate()->first();
                if ($locked === null) {
                    return null;
                }
                DB::table(self::TABLA)->where('id', $fila->id)->update([
                    'estado' => 'Vencida',
                    'actualizado_en' => $ahora,
                ]);
                $coord = DB::table('seguimiento_estudiante.coordinacion_ambito')
                    ->where(['id_escuela' => $fila->id_escuela, 'id_periodo' => $fila->id_periodo])
                    ->value('id_persona');

                return $coord !== null ? (int) $coord : null;
            });

            if ($coordinadorPersona !== null) {
                $usuario = DB::table('seguimiento_estudiante.identidad_cuenta')->where('id_persona', $coordinadorPersona)->value('id_usuario');
                if ($usuario !== null) {
                    DB::table('seguimiento_estudiante.tutoria_aviso')->insertOrIgnore([
                        'id_usuario' => $usuario,
                        'id_persona' => $coordinadorPersona,
                        'mensaje' => 'Una derivación F6-A venció su plazo sin contrarreferencia.',
                        'clave_evento' => 'f6-vencida|'.$fila->id,
                    ]);
                }
            }
            $conteo++;
        }

        return $conteo;
    }

    private function derivacionAutorizada(int $personaActor, int $estudianteId, int $derivacionId): object
    {
        $derivacion = DB::table(self::TABLA)
            ->where('id', $derivacionId)
            ->where('id_estudiante', $estudianteId)
            ->lockForUpdate()
            ->first();
        throw_if($derivacion === null, ModelNotFoundException::class);

        $contexto = $this->policy->exigirTutorVigente($personaActor, $estudianteId, (int) $derivacion->id_periodo);
        if ((int) $derivacion->id_escuela !== $contexto->id_escuela) {
            throw new ModelNotFoundException('La derivación no pertenece a la escuela vigente.');
        }
        $this->longitudinal->exigirAbierto($estudianteId);

        return $derivacion;
    }
}
