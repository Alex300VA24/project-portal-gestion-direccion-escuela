<?php

namespace App\Modules\SeguimientoEstudiante\Services\Tutoria;

use App\Models\User;
use App\Shared\Services\Integraciones\BienestarParaSeguimiento;
use Carbon\CarbonImmutable;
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
    ) {}

    public function remitir(
        User $actor,
        int $personaActor,
        int $atencionId,
        string $claveEnvio,
        string $areaDestino,
        string $motivo,
        string $resumenAcademico,
    ): object {
        return DB::transaction(function () use ($actor, $personaActor, $atencionId, $claveEnvio, $areaDestino, $motivo, $resumenAcademico): object {
            $existente = DB::table(self::TABLA)->where('clave_envio', $claveEnvio)->lockForUpdate()->first();
            if ($existente !== null && $existente->estado !== 'Pendiente entrega') {
                return $existente;
            }

            $atencion = DB::table('seguimiento_estudiante.atencion as a')
                ->join('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 's.id_estudiante')
                ->where('a.id_atencion', $atencionId)
                ->first(['a.id_atencion', 's.id_estudiante', 's.id_periodo', 'e.id_escuela']);
            throw_if($atencion === null, ModelNotFoundException::class);

            $plazoDias = (int) (DB::table(AsignacionAutomaticaService::CONFIG)
                ->where(['id_escuela' => $atencion->id_escuela, 'id_periodo' => $atencion->id_periodo])
                ->value('plazo_derivacion_dias') ?? 15);

            $ahora = CarbonImmutable::now('America/Lima');
            $fechaLimite = $ahora->addDays($plazoDias)->toDateString();

            $idCasoBienestar = null;
            $estado = 'Remitida';
            try {
                $idCasoBienestar = $this->bienestar->remitirCasoAcademico(
                    (int) $atencion->id_estudiante,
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
                    'id_estudiante' => $atencion->id_estudiante,
                    'id_escuela' => $atencion->id_escuela,
                    'id_periodo' => $atencion->id_periodo,
                    'id_caso_bienestar' => $idCasoBienestar,
                    'area_destino' => $areaDestino,
                    'motivo' => $motivo,
                    'resumen_academico' => $resumenAcademico,
                    'fecha_remision' => $ahora->toIso8601String(),
                    'fecha_limite' => $fechaLimite,
                    'estado' => $estado,
                    'registrado_por' => $actor->id,
                ]);
            } else {
                $id = (int) $existente->id;
                DB::table(self::TABLA)->where('id', $id)->update([
                    'id_caso_bienestar' => $idCasoBienestar,
                    'estado' => $estado,
                    'actualizado_en' => now(),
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

    public function registrarContrarreferencia(int $derivacionId, string $fechaRespuesta, string $recomendaciones): void
    {
        DB::transaction(function () use ($derivacionId, $fechaRespuesta, $recomendaciones): void {
            $derivacion = DB::table(self::TABLA)->where('id', $derivacionId)->lockForUpdate()->first();
            throw_if($derivacion === null, ModelNotFoundException::class);

            if (in_array($derivacion->estado, ['Contrarreferida', 'Cerrada sin respuesta'], true)) {
                throw ValidationException::withMessages(['estado' => 'La derivación ya fue resuelta.']);
            }

            $fechaResp = CarbonImmutable::parse($fechaRespuesta, 'America/Lima');
            $fechaRem = CarbonImmutable::parse($derivacion->fecha_remision, 'America/Lima');
            if ($fechaResp->lt($fechaRem->startOfDay())) {
                throw ValidationException::withMessages(['fecha_contrarreferencia' => 'La fecha de respuesta no puede ser anterior a la remisión.']);
            }

            DB::table(self::TABLA)->where('id', $derivacionId)->update([
                'estado' => 'Contrarreferida',
                'fecha_contrarreferencia' => $fechaResp->toIso8601String(),
                'recomendaciones' => $recomendaciones,
                'actualizado_en' => now(),
            ]);

            $coordinador = DB::table('seguimiento_estudiante.coordinacion_ambito')
                ->where(['id_escuela' => $derivacion->id_escuela, 'id_periodo' => $derivacion->id_periodo])
                ->value('id_persona');
            if ($coordinador !== null) {
                $this->avisos->avisar((int) $coordinador, 'Se recibió contrarreferencia F6-B para seguimiento académico.');
            }
        });
    }

    public function cerrarSinRespuesta(int $derivacionId, string $motivoCierre): void
    {
        DB::transaction(function () use ($derivacionId, $motivoCierre): void {
            $derivacion = DB::table(self::TABLA)->where('id', $derivacionId)->lockForUpdate()->first();
            throw_if($derivacion === null, ModelNotFoundException::class);

            if ($derivacion->estado === 'Contrarreferida') {
                throw ValidationException::withMessages(['estado' => 'La derivación ya cuenta con contrarreferencia F6-B.']);
            }

            DB::table(self::TABLA)->where('id', $derivacionId)->update([
                'estado' => 'Cerrada sin respuesta',
                'motivo_cierre' => $motivoCierre,
                'actualizado_en' => now(),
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
        foreach ($vencidas as $fila) {
            DB::table(self::TABLA)->where('id', $fila->id)->update([
                'estado' => 'Vencida',
                'actualizado_en' => now(),
            ]);
            $coordinador = DB::table('seguimiento_estudiante.coordinacion_ambito')
                ->where(['id_escuela' => $fila->id_escuela, 'id_periodo' => $fila->id_periodo])
                ->value('id_persona');
            if ($coordinador !== null) {
                $usuario = DB::table('seguimiento_estudiante.identidad_cuenta')->where('id_persona', $coordinador)->value('id_usuario');
                if ($usuario !== null) {
                    DB::table('seguimiento_estudiante.tutoria_aviso')->insertOrIgnore([
                        'id_usuario' => $usuario,
                        'id_persona' => $coordinador,
                        'mensaje' => 'Una derivación F6-A venció su plazo sin contrarreferencia.',
                        'clave_evento' => 'f6-vencida|'.$fila->id,
                    ]);
                }
            }
            $conteo++;
        }

        return $conteo;
    }
}
