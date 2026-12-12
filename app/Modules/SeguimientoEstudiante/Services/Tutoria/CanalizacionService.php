<?php

namespace App\Modules\SeguimientoEstudiante\Services\Tutoria;

use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CanalizacionService
{
    public function __construct(
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly ExpedientePolicy $policy,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    public function pendientesEnAmbito(int $personaCoordinador, int $escuela, int $periodo): Collection
    {
        $ambito = $this->asignaciones->ambitos($personaCoordinador)
            ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
            ->first(['ambito.id_persona']);
        throw_if($ambito === null, ModelNotFoundException::class);

        return DB::table(ExpedienteLongitudinalService::CASOS.' as c')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->where('c.id_escuela', $escuela)
            ->where('c.id_periodo', $periodo)
            ->whereIn('c.estado', ['Pendiente de canalización', 'Revisión requerida'])
            ->orderBy('c.id')
            ->get(['c.*', 'e.codigo_universitario', 'p.nombres', 'p.apellido_paterno']);
    }

    public function canalizar(int $personaCoordinador, int $escuela, int $periodo, int $idCaso): int
    {
        [$idSolicitud, $personaTutor, $claveCaso] = DB::transaction(function () use ($personaCoordinador, $escuela, $periodo, $idCaso): array {
            SolicitudTutoriaService::bloquearAgenda();
            $ambito = $this->asignaciones->ambitos($personaCoordinador)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
                ->sharedLock()->first(['ambito.id_persona']);
            throw_if($ambito === null, ModelNotFoundException::class);

            $caso = DB::table(ExpedienteLongitudinalService::CASOS)
                ->where('id', $idCaso)->where('id_escuela', $escuela)->where('id_periodo', $periodo)
                ->lockForUpdate()->first();
            throw_if($caso === null, ModelNotFoundException::class);

            $ahora = now('America/Lima')->toIso8601String();
            $yaCreada = DB::table('seguimiento_estudiante.solicitud_estudiante')
                ->where('id_caso', $caso->id)
                ->value('id_solicitud');
            if ($yaCreada !== null) {
                DB::table(ExpedienteLongitudinalService::CASOS)->where('id', $caso->id)->update([
                    'estado' => 'Canalizado', 'actualizado_en' => $ahora,
                ]);

                return [(int) $yaCreada, null, null];
            }

            $tutor = $this->policy->tutoriasVigentes()
                ->where('asignacion.id_estudiante', $caso->id_estudiante)
                ->where('asignacion.id_periodo', $periodo)
                ->select('docente.id_persona')
                ->first();

            if ($tutor === null) {
                throw ValidationException::withMessages(['caso' => 'Asigna primero un tutor habilitado antes de canalizar el caso.']);
            }

            $idSolicitud = (int) DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
                'id_estudiante' => $caso->id_estudiante,
                'id_periodo' => $periodo,
                'tipo' => 'Tutoria',
                'clave_envio' => (string) Str::uuid(),
                'id_caso' => $caso->id,
                'id_alerta' => $caso->id_alerta,
                'asunto' => 'Canalización de seguimiento ('.$caso->clave.')',
                'descripcion' => 'Atención generada desde seguimiento proactivo '.$caso->clave.'.',
                'estado' => 'Pendiente',
            ], 'id_solicitud');

            DB::table(ExpedienteLongitudinalService::CASOS)->where('id', $caso->id)->update([
                'estado' => 'Canalizado', 'actualizado_en' => $ahora,
            ]);

            return [$idSolicitud, (int) $tutor->id_persona, (string) $caso->clave];
        });

        if ($personaTutor !== null && $claveCaso !== null) {
            $this->avisos->avisar($personaTutor, 'Tienes un caso canalizado para atención de tutoría ('.$claveCaso.').');
        }

        return $idSolicitud;
    }
}
