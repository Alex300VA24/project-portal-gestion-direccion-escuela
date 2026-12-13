<?php

namespace App\Modules\SeguimientoEstudiante\Services\Tutoria;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SeguimientoIndividualService
{
    public const TABLA = 'seguimiento_estudiante.seguimiento_individual';

    public const REVISIONES = 'seguimiento_estudiante.seguimiento_revision';

    public function __construct(
        private readonly ExpedientePolicy $policy,
        private readonly ExpedienteLongitudinalService $longitudinal,
    ) {}

    public function abrir(
        User $actor,
        int $personaActor,
        int $estudiante,
        int $periodo,
        string $objetivo,
        ?string $proximaRevision = null,
        ?int $atencionId = null,
    ): int {
        return DB::transaction(function () use ($actor, $personaActor, $estudiante, $periodo, $objetivo, $proximaRevision, $atencionId): int {
            $contexto = $this->policy->exigirTutorVigente($personaActor, $estudiante, $periodo);
            $this->longitudinal->exigirAbierto($estudiante);

            if ($atencionId !== null) {
                $atencionValida = DB::table('seguimiento_estudiante.atencion as a')
                    ->join('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
                    ->leftJoin('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
                    ->where('a.id_atencion', $atencionId)
                    ->where('ta.id_estudiante', $estudiante)
                    ->where('ta.id_periodo', $periodo)
                    ->where('ta.id_docente', $contexto->id_docente)
                    ->where(fn ($q) => $q->whereNull('s.id_estudiante')->orWhere('s.id_estudiante', $estudiante))
                    ->exists();
                throw_unless($atencionValida, ModelNotFoundException::class);
            }

            $id = (int) DB::table(self::TABLA)->insertGetId([
                'id_estudiante' => $estudiante,
                'id_periodo' => $periodo,
                'id_atencion_origen' => $atencionId,
                'objetivo' => $objetivo,
                'proxima_revision' => $proximaRevision,
                'estado' => 'Abierto',
                'creado_por' => $actor->id,
                'creado_en' => now('America/Lima')->toIso8601String(),
            ]);

            DB::table(self::REVISIONES)->insert([
                'id_seguimiento' => $id,
                'objetivo' => $objetivo,
                'observacion' => 'Apertura de seguimiento individual.',
                'proxima_revision' => $proximaRevision,
                'registrado_por' => $actor->id,
                'registrado_en' => now('America/Lima')->toIso8601String(),
            ]);

            return $id;
        });
    }

    public function agregarRevision(
        User $actor,
        int $personaActor,
        int $estudiante,
        int $seguimientoId,
        string $objetivo,
        string $observacion,
        ?string $proximaRevision = null,
    ): int {
        return DB::transaction(function () use ($actor, $personaActor, $estudiante, $seguimientoId, $objetivo, $observacion, $proximaRevision): int {
            $seg = DB::table(self::TABLA)
                ->where('id', $seguimientoId)
                ->where('id_estudiante', $estudiante)
                ->lockForUpdate()
                ->first();
            throw_if($seg === null, ModelNotFoundException::class);

            $this->policy->exigirTutorVigente($personaActor, $estudiante, (int) $seg->id_periodo);
            $this->longitudinal->exigirAbierto($estudiante);

            if ($seg->estado !== 'Abierto') {
                throw ValidationException::withMessages(['estado' => 'El seguimiento individual ya está cerrado.']);
            }

            $revId = (int) DB::table(self::REVISIONES)->insertGetId([
                'id_seguimiento' => $seguimientoId,
                'objetivo' => $objetivo,
                'observacion' => $observacion,
                'proxima_revision' => $proximaRevision,
                'registrado_por' => $actor->id,
                'registrado_en' => now('America/Lima')->toIso8601String(),
            ]);

            DB::table(self::TABLA)->where('id', $seguimientoId)->update([
                'objetivo' => $objetivo,
                'proxima_revision' => $proximaRevision,
            ]);

            return $revId;
        });
    }

    public function cerrar(User $actor, int $personaActor, int $estudiante, int $seguimientoId, string $motivo): void
    {
        DB::transaction(function () use ($actor, $personaActor, $estudiante, $seguimientoId, $motivo): void {
            $seg = DB::table(self::TABLA)
                ->where('id', $seguimientoId)
                ->where('id_estudiante', $estudiante)
                ->lockForUpdate()
                ->first();
            throw_if($seg === null, ModelNotFoundException::class);

            $this->policy->exigirTutorVigente($personaActor, $estudiante, (int) $seg->id_periodo);
            $this->longitudinal->exigirAbierto($estudiante);

            if ($seg->estado === 'Cerrado' && $seg->motivo_cierre === $motivo) {
                return;
            }
            if ($seg->estado === 'Cerrado') {
                throw ValidationException::withMessages(['estado' => 'El seguimiento ya se encuentra cerrado.']);
            }

            DB::table(self::TABLA)->where('id', $seguimientoId)->update([
                'estado' => 'Cerrado',
                'proxima_revision' => null,
                'motivo_cierre' => $motivo,
                'cerrado_por' => $actor->id,
                'cerrado_en' => now('America/Lima')->toIso8601String(),
            ]);

            $otrosAbiertos = DB::table(self::TABLA)
                ->where(['id_estudiante' => $seg->id_estudiante, 'id_periodo' => $seg->id_periodo, 'estado' => 'Abierto'])
                ->exists();

            if (! $otrosAbiertos) {
                DB::table(ExpedienteLongitudinalService::CASOS)
                    ->where(['id_estudiante' => $seg->id_estudiante, 'id_periodo' => $seg->id_periodo])
                    ->where('estado', 'Canalizado')
                    ->update(['estado' => 'Monitoreado', 'actualizado_en' => now('America/Lima')->toIso8601String()]);
            }
        });
    }

    public function notificarRevisionesVencidas(): int
    {
        $hoy = now('America/Lima')->toDateString();
        $vencidos = DB::table(self::TABLA.' as s')
            ->join('seguimiento_estudiante.tutor_asignacion as ta', fn ($j) => $j
                ->on('ta.id_estudiante', '=', 's.id_estudiante')
                ->on('ta.id_periodo', '=', 's.id_periodo')
                ->where('ta.tipo', 'Tutoria')
                ->where('ta.estado', 'Activa'))
            ->join('core.docente as d', 'd.id_docente', '=', 'ta.id_docente')
            ->where('s.estado', 'Abierto')
            ->whereNotNull('s.proxima_revision')
            ->where('s.proxima_revision', '<=', $hoy)
            ->get(['s.id', 's.proxima_revision', 'd.id_persona']);

        $avisados = 0;
        foreach ($vencidos as $fila) {
            $clave = "seg-rev|{$fila->id}|{$fila->proxima_revision}";
            $usuario = DB::table('seguimiento_estudiante.identidad_cuenta')->where('id_persona', $fila->id_persona)->value('id_usuario');
            if ($usuario === null) {
                continue;
            }
            $insertado = DB::table('seguimiento_estudiante.tutoria_aviso')->insertOrIgnore([
                'id_usuario' => $usuario,
                'id_persona' => $fila->id_persona,
                'mensaje' => 'Tienes una revisión programada de seguimiento individual pendiente.',
                'clave_evento' => $clave,
            ]);
            if ($insertado > 0) {
                $avisados++;
            }
        }

        return $avisados;
    }
}
