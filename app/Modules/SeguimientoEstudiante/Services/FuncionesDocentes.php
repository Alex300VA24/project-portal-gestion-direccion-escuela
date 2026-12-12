<?php

namespace App\Modules\SeguimientoEstudiante\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class FuncionesDocentes
{
    public function consultar(int $persona): array
    {
        $hoy = now('America/Lima')->toDateString();
        $periodos = DB::table('core.periodo_academico as periodo')
            ->where('periodo.estado', 'Activo')->where('periodo.fecha_inicio', '<=', $hoy)
            ->where('periodo.fecha_fin', '>=', $hoy);
        $tutoria = (clone $periodos)
            ->join('seguimiento_estudiante.tutor_habilitado as h', 'h.id_periodo', '=', 'periodo.id_periodo')
            ->join('core.docente as docente', 'docente.id_docente', '=', 'h.id_docente')
            ->join('core.escuela_profesional as escuela', 'escuela.id_escuela', '=', 'h.id_escuela')
            ->where('docente.id_persona', $persona)->where('docente.estado', 'Activo')
            ->whereNotExists(DB::table('seguimiento_estudiante.coordinacion_ambito as c')
                ->whereColumn('c.id_persona', 'docente.id_persona')->whereColumn('c.id_escuela', 'h.id_escuela')
                ->whereColumn('c.id_periodo', 'h.id_periodo'))
            ->orderBy('periodo.codigo')->orderBy('escuela.nombre')->get(['periodo.codigo as periodo', 'escuela.nombre as escuela']);
        try {
            $teoria = (clone $periodos)
                ->join('core.seccion as s', 's.id_periodo', '=', 'periodo.id_periodo')
                ->join('gestion_horarios.actividad_academica as a', 'a.id_seccion', '=', 's.id_seccion')
                ->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
                ->join('core.docente as docente', 'docente.id_docente', '=', 'ad.id_docente')
                ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
                ->join('core.curso as curso', 'curso.id_curso', '=', 'cp.id_curso')
                ->join('core.plan_estudios as plan', 'plan.id_plan', '=', 'cp.id_plan')
                ->join('core.escuela_profesional as escuela', 'escuela.id_escuela', '=', 'plan.id_escuela')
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
            $teoria = null;
        }

        return compact('tutoria', 'teoria');
    }
}
