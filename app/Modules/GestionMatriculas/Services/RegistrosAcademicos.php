<?php

namespace App\Modules\GestionMatriculas\Services;

use Illuminate\Support\Facades\DB;

/**
 * Lo que otros módulos necesitan saber de la matrícula de un período. Matricular no Regular es dueño
 * de estos datos y los entrega ya calculados; Bienestar los consume por un contrato, sin leer este
 * esquema (el puente está en App\Shared\Services\Integraciones).
 */
final class RegistrosAcademicos
{
    /**
     * Un registro por estudiante y curso matriculado en el período.
     *
     * @return list<array{codigo: string, periodo: string, curso: string, veces: int, inasistencia: float, creditos_periodo: int, creditos_pendientes: ?int, promedio: ?float}>
     */
    public function delPeriodo(string $codigoPeriodo): array
    {
        $periodo = DB::table('core.periodo_academico')->where('codigo', $codigoPeriodo)->first(['id_periodo', 'fecha_inicio']);
        if (! $periodo) {
            return [];
        }

        $filas = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'd.id_matricula')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'm.id_estudiante')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->where('s.id_periodo', $periodo->id_periodo)->where('m.estado', '<>', 'Anulada')->where('d.estado', 'Matriculado')
            ->selectRaw('m.id_estudiante, e.id_plan, e.codigo_universitario as codigo, s.id_curso_plan, cu.nombre as curso, cu.creditos, d.id_detalle, '
                .'(select count(*) from gestion_matriculas.asistencia x where x.id_detalle = d.id_detalle) as clases, '
                ."(select count(*) from gestion_matriculas.asistencia x where x.id_detalle = d.id_detalle and x.estado = 'Falta') as faltas")
            ->get();
        if ($filas->isEmpty()) {
            return [];
        }

        $historial = DB::table('gestion_matriculas.v_historial_academico as h')
            ->join('core.periodo_academico as ph', 'ph.id_periodo', '=', 'h.id_periodo')
            ->whereIn('h.id_estudiante', $filas->pluck('id_estudiante')->unique())
            ->where('ph.fecha_inicio', '<', $periodo->fecha_inicio)
            ->get(['h.id_estudiante', 'h.id_curso_plan', 'h.creditos', 'h.nota_final', 'h.condicion'])
            ->groupBy('id_estudiante');
        $totalPlan = DB::table('core.curso_plan as cp')->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->groupBy('cp.id_plan')->selectRaw('cp.id_plan, sum(cu.creditos) as total')->pluck('total', 'id_plan');
        $creditosPeriodo = $filas->groupBy('id_estudiante')->map(fn ($g) => (int) round($g->sum('creditos')));

        $registros = [];
        foreach ($filas as $f) {
            $previos = $historial[$f->id_estudiante] ?? collect();
            $aprobados = $previos->where('condicion', 'Aprobado')->unique('id_curso_plan')->sum('creditos');
            $conNota = $previos->whereNotNull('nota_final');
            $creditosConNota = $conNota->sum('creditos');
            $registros[] = [
                'codigo' => $f->codigo,
                'periodo' => $codigoPeriodo,
                'curso' => $f->curso,
                'veces' => 1 + $previos->where('id_curso_plan', $f->id_curso_plan)->where('condicion', 'Desaprobado')->count(),
                'inasistencia' => $f->clases > 0 ? round($f->faltas / $f->clases * 100, 2) : 0.0,
                'creditos_periodo' => $creditosPeriodo[$f->id_estudiante],
                'creditos_pendientes' => isset($totalPlan[$f->id_plan]) ? (int) max(0, round($totalPlan[$f->id_plan] - $aprobados)) : null,
                'promedio' => $creditosConNota > 0 ? round($conNota->sum(fn ($h) => (float) $h->nota_final * (float) $h->creditos) / $creditosConNota, 2) : null,
            ];
        }

        return $registros;
    }

    /**
     * Estudiantes matriculados en las secciones de un docente.
     *
     * @return list<array{codigo: string, nombres: string, apellidos: string, curso: string, creditos: int}>
     */
    public function delDocente(string $codigoDocente, string $codigoPeriodo): array
    {
        return DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'd.id_matricula')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'm.id_estudiante')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->join('core.docente as dc', 'dc.id_docente', '=', 's.id_docente_responsable')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 's.id_periodo')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->where('dc.codigo_docente', $codigoDocente)->where('pa.codigo', $codigoPeriodo)
            ->where('m.estado', '<>', 'Anulada')->where('d.estado', 'Matriculado')
            ->orderBy('cu.nombre')->orderBy('p.apellido_paterno')->orderBy('p.nombres')
            ->get(['e.codigo_universitario as codigo', 'p.nombres', DB::raw("concat_ws(' ', p.apellido_paterno, p.apellido_materno) as apellidos"), 'cu.nombre as curso', 'cu.creditos'])
            ->map(fn ($f) => ['codigo' => $f->codigo, 'nombres' => $f->nombres, 'apellidos' => $f->apellidos, 'curso' => $f->curso, 'creditos' => (int) round($f->creditos)])
            ->all();
    }
}
