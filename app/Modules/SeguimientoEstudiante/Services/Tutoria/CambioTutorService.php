<?php

namespace App\Modules\SeguimientoEstudiante\Services\Tutoria;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CambioTutorService
{
    public const TABLA = 'seguimiento_estudiante.tutoria_cambio_tutor';

    public function __construct(
        private readonly ExpedientePolicy $policy,
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    public function solicitar(User $actor, int $persona, int $estudianteId, int $periodo, string $motivo): int
    {
        return DB::transaction(function () use ($actor, $persona, $estudianteId, $periodo, $motivo): int {
            $estudiante = $this->policy->visibles($actor, $persona)
                ->findOrFail($estudianteId, ['id_estudiante', 'id_persona', 'id_escuela', 'estado']);

            if (! $this->policy->puedeSolicitar($actor, $persona, $estudiante)) {
                throw ValidationException::withMessages(['motivo' => 'Solo el estudiante activo puede solicitar un cambio de tutor.']);
            }

            $hoy = now('America/Lima')->toDateString();
            $asignacion = DB::table('seguimiento_estudiante.tutor_asignacion')
                ->where('id_estudiante', $estudiante->id_estudiante)
                ->where('id_periodo', $periodo)
                ->where('tipo', 'Tutoria')
                ->where('estado', 'Activa')
                ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy))
                ->lockForUpdate()
                ->first();

            if ($asignacion === null) {
                throw ValidationException::withMessages(['id_periodo' => 'No tienes una tutoría activa en este período para solicitar cambio.']);
            }

            $pendiente = DB::table(self::TABLA)
                ->where('id_asignacion', $asignacion->id_asignacion)
                ->where('estado', 'Pendiente')
                ->value('id');
            if ($pendiente !== null) {
                return (int) $pendiente;
            }

            $id = (int) DB::table(self::TABLA)->insertGetId([
                'id_estudiante' => $estudiante->id_estudiante,
                'id_periodo' => $periodo,
                'id_asignacion' => $asignacion->id_asignacion,
                'motivo' => $motivo,
            ]);

            $coordinador = DB::table('seguimiento_estudiante.coordinacion_ambito')
                ->where('id_escuela', $estudiante->id_escuela)
                ->where('id_periodo', $periodo)
                ->value('id_persona');
            if ($coordinador !== null) {
                $this->avisos->avisar((int) $coordinador, 'Un estudiante solicitó cambio de tutor.');
            }

            return $id;
        });
    }

    public function resolver(
        User $actor,
        int $personaCoordinador,
        int $escuela,
        int $periodo,
        int $idCambio,
        string $decision,
        string $motivo,
        ?int $idDocenteReemplazo = null,
    ): void {
        DB::transaction(function () use ($actor, $personaCoordinador, $escuela, $periodo, $idCambio, $decision, $motivo, $idDocenteReemplazo): void {
            SolicitudTutoriaService::bloquearAgenda();
            $ambito = $this->asignaciones->ambitos($personaCoordinador)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
                ->sharedLock()->first(['ambito.id_persona']);
            throw_if($ambito === null, ModelNotFoundException::class);

            $cambio = DB::table(self::TABLA.' as c')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
                ->where('c.id', $idCambio)
                ->where('c.id_periodo', $periodo)
                ->where('e.id_escuela', $escuela)
                ->lock('for update of c')
                ->first(['c.*', 'e.id_persona as persona_estudiante']);
            throw_if($cambio === null, ModelNotFoundException::class);

            if ($cambio->estado !== 'Pendiente') {
                throw ValidationException::withMessages(['decision' => 'Esta solicitud de cambio de tutor ya fue resuelta.']);
            }

            if ($decision === 'Aprobada') {
                if ($idDocenteReemplazo === null || $idDocenteReemplazo <= 0) {
                    throw ValidationException::withMessages(['id_docente' => 'Selecciona un docente habilitado de reemplazo.']);
                }
                $this->asignaciones->asignar($personaCoordinador, $actor->id, $escuela, $periodo, [
                    'id_estudiante' => $cambio->id_estudiante,
                    'id_docente' => $idDocenteReemplazo,
                    'id_asignacion' => $cambio->id_asignacion,
                    'motivo' => $motivo,
                ]);
            } else {
                $this->avisos->avisar((int) $cambio->persona_estudiante, 'Tu solicitud de cambio de tutor fue revisada por Coordinación.');
            }

            DB::table(self::TABLA)->where('id', $idCambio)->update([
                'estado' => $decision,
                'decision_motivo' => $motivo,
                'resuelto_por' => $actor->id,
                'resuelto_en' => now(),
            ]);
        });
    }
}
