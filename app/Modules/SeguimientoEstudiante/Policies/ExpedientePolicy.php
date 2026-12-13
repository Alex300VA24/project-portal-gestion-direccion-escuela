<?php

namespace App\Modules\SeguimientoEstudiante\Policies;

use App\Models\User;
use App\Services\Portal\PortalAccessService;
use App\Shared\Models\Core\Estudiante;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class ExpedientePolicy
{
    /** @return Builder<Estudiante> */
    public function visibles(User $user, int $persona): Builder
    {
        return Estudiante::query()->where(function (Builder $scope) use ($user, $persona): void {
            $scope->where('core.estudiante.id_persona', $persona);

            if ($user->can('seguimiento-estudiante.directorio.coordinacion')) {
                $scope->orWhereExists($this->coordinacion($user, $persona));
            }

            if ($user->can('seguimiento-estudiante.tutoria.view')) {
                $scope->orWhereExists($this->asignacionesVigentes($persona)
                    ->whereColumn('asignacion.id_estudiante', 'core.estudiante.id_estudiante'));
            }
        });
    }

    /** Correlacionada con core.estudiante, tanto para el directorio como para los contadores. */
    public function coordinacion(User $user, int $persona): QueryBuilder
    {
        $hoy = now('America/Lima')->toDateString();

        return DB::table('seguimiento_estudiante.coordinacion_ambito as ambito')
            ->join('core.periodo_academico as periodo_ambito', 'periodo_ambito.id_periodo', '=', 'ambito.id_periodo')
            ->where('ambito.id_persona', $persona)
            ->when(app(PortalAccessService::class)->activeRole($user, session('portal.active_role')) === 'profesor',
                fn ($consulta) => $consulta->whereExists(DB::table('core.docente as coordinador')
                    ->whereColumn('coordinador.id_persona', 'ambito.id_persona')->where('coordinador.estado', 'Activo')))
            ->whereColumn('ambito.id_escuela', 'core.estudiante.id_escuela')
            ->where('periodo_ambito.estado', 'Activo')
            ->where('periodo_ambito.fecha_inicio', '<=', $hoy)
            ->where('periodo_ambito.fecha_fin', '>=', $hoy)
            ->where(function (QueryBuilder $pertenece): void {
                $pertenece->whereColumn('core.estudiante.id_periodo_ingreso', 'ambito.id_periodo')
                    ->orWhereExists(DB::table('gestion_matriculas.v_detalle_matricula_no_anulada as detalle')
                        ->whereColumn('detalle.id_estudiante', 'core.estudiante.id_estudiante')
                        ->whereColumn('detalle.id_periodo', 'ambito.id_periodo')
                        ->where('detalle.estado_detalle', 'Matriculado'))
                    ->orWhereExists(DB::table('seguimiento_estudiante.tutor_asignacion as tutoria')
                        ->whereColumn('tutoria.id_estudiante', 'core.estudiante.id_estudiante')
                        ->whereColumn('tutoria.id_periodo', 'ambito.id_periodo')
                        ->where('tutoria.tipo', 'Tutoria')->where('tutoria.estado', 'Activa'));
            });
    }

    public function asignacionesVigentes(int $persona): QueryBuilder
    {
        return $this->tutoriasVigentes()->where('docente.id_persona', $persona);
    }

    public function tutoriasVigentes(): QueryBuilder
    {
        $hoy = now('America/Lima')->toDateString();

        return DB::table('seguimiento_estudiante.tutor_asignacion as asignacion')
            ->selectRaw('1')
            ->join('core.docente as docente', 'docente.id_docente', '=', 'asignacion.id_docente')
            ->join('core.periodo_academico as periodo', 'periodo.id_periodo', '=', 'asignacion.id_periodo')
            ->join('core.estudiante as alumno_tutoria', 'alumno_tutoria.id_estudiante', '=', 'asignacion.id_estudiante')
            ->join('seguimiento_estudiante.tutor_habilitado as habilitacion', fn ($join) => $join
                ->on('habilitacion.id_docente', '=', 'asignacion.id_docente')
                ->on('habilitacion.id_periodo', '=', 'asignacion.id_periodo')
                ->on('habilitacion.id_escuela', '=', 'alumno_tutoria.id_escuela'))
            ->whereNotExists(DB::table('seguimiento_estudiante.coordinacion_ambito as coordinacion')
                ->whereColumn('coordinacion.id_persona', 'docente.id_persona')
                ->whereColumn('coordinacion.id_escuela', 'habilitacion.id_escuela')
                ->whereColumn('coordinacion.id_periodo', 'habilitacion.id_periodo'))
            ->where('docente.estado', 'Activo')
            ->where('asignacion.tipo', 'Tutoria')
            ->where('asignacion.estado', 'Activa')
            ->whereRaw('COALESCE(asignacion.fecha_inicio, asignacion.fecha_asignacion) <= ?', [$hoy])
            ->where(function (QueryBuilder $vigencia) use ($hoy): void {
                $vigencia->whereNull('asignacion.fecha_fin')->orWhere('asignacion.fecha_fin', '>=', $hoy);
            })
            ->where('periodo.estado', 'Activo')
            ->where('periodo.fecha_inicio', '<=', $hoy)
            ->where('periodo.fecha_fin', '>=', $hoy);
    }

    public function puedeSolicitar(User $user, int $persona, Estudiante $estudiante): bool
    {
        return $user->can('seguimiento-estudiante.solicitud.create')
            && (int) $estudiante->id_persona === $persona
            && $estudiante->estado === 'Activo';
    }

    /**
     * Exige relación tutorial activa y vigente del docente sobre el estudiante en el período exacto.
     */
    public function exigirTutorVigente(int $personaTutor, int $estudianteId, int $periodoId): object
    {
        $est = DB::table('core.estudiante')
            ->where('id_estudiante', $estudianteId)
            ->first(['id_estudiante', 'id_persona', 'id_escuela', 'estado']);

        if ($est === null || $est->estado !== 'Activo') {
            throw new ModelNotFoundException('El estudiante no se encuentra activo.');
        }

        if ((int) $est->id_persona === $personaTutor) {
            throw new AuthorizationException('No puedes actuar como tutor sobre tu propio expediente.');
        }

        $asignacion = $this->tutoriasVigentes()
            ->where('asignacion.id_estudiante', $estudianteId)
            ->where('asignacion.id_periodo', $periodoId)
            ->where('docente.id_persona', $personaTutor)
            ->select('asignacion.id_asignacion', 'asignacion.id_docente', 'alumno_tutoria.id_escuela')
            ->sharedLock()
            ->first();

        if ($asignacion === null) {
            throw new AuthorizationException('Solo el tutor vigente asignado en este período y escuela puede modificar este registro.');
        }

        return (object) [
            'id_asignacion' => (int) $asignacion->id_asignacion,
            'id_docente' => (int) $asignacion->id_docente,
            'id_escuela' => (int) $asignacion->id_escuela,
            'id_persona_estudiante' => (int) $est->id_persona,
        ];
    }
}
