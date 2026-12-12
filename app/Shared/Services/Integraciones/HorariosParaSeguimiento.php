<?php

namespace App\Shared\Services\Integraciones;

use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Puente de lectura de carga horaria docente entre Gestión de Horarios y Seguimiento al Estudiante.
 */
final class HorariosParaSeguimiento
{
    public function seccionesTeoriaConfirmadas(int $persona): ?Collection
    {
        $hoy = now('America/Lima')->toDateString();

        try {
            return DB::table('core.periodo_academico as periodo')
                ->join('core.seccion as s', 's.id_periodo', '=', 'periodo.id_periodo')
                ->join('gestion_horarios.actividad_academica as a', 'a.id_seccion', '=', 's.id_seccion')
                ->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
                ->join('core.docente as docente', 'docente.id_docente', '=', 'ad.id_docente')
                ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
                ->join('core.curso as curso', 'curso.id_curso', '=', 'cp.id_curso')
                ->join('core.plan_estudios as plan', 'plan.id_plan', '=', 'cp.id_plan')
                ->join('core.escuela_profesional as escuela', 'escuela.id_escuela', '=', 'plan.id_escuela')
                ->where('periodo.estado', 'Activo')->where('periodo.fecha_inicio', '<=', $hoy)
                ->where('periodo.fecha_fin', '>=', $hoy)
                ->where('docente.id_persona', $persona)->where('docente.estado', 'Activo')
                ->whereRaw("upper(s.estado) = 'ACTIVA'")
                ->where('ad.estado', 'CONFIRMADA')->where('a.tipo_actividad', 'TEORIA')->distinct()
                ->orderBy('periodo.codigo')->orderBy('escuela.nombre')->orderBy('curso.codigo')->orderBy('s.codigo')
                ->get(['periodo.codigo as periodo', 'escuela.nombre as escuela', 'curso.codigo as curso', 's.codigo as seccion', 's.id_seccion']);
        } catch (QueryException $error) {
            if (! in_array($error->getCode(), ['42P01', '42501'], true)) {
                throw $error;
            }
            report($error);

            return null;
        }
    }
}
