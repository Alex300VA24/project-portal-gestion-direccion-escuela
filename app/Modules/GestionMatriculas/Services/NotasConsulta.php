<?php

namespace App\Modules\GestionMatriculas\Services;

use App\Modules\GestionMatriculas\Support\Catalogos;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Consulta de notas: el alumno ve las suyas y la dirección revisa las de todos sin poder cambiarlas. */
final class NotasConsulta
{
    /**
     * Cursos del estudiante agrupados por período, con la nota de cada componente y su asistencia.
     *
     * @return Collection<string, Collection<int, object>> [código de período => cursos]
     */
    public function delEstudiante(int $idEstudiante): Collection
    {
        $cursos = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'd.id_matricula')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 's.id_periodo')
            ->leftJoin('gestion_matriculas.acta_notas as a', 'a.id_seccion', '=', 's.id_seccion')
            ->where('m.id_estudiante', $idEstudiante)->where('m.estado', '<>', 'Anulada')
            ->orderByDesc('pa.fecha_inicio')->orderBy('cu.nombre')
            ->selectRaw("d.id_detalle, d.id_seccion, d.estado, d.nota_final, cu.codigo as codigo_curso, cu.nombre as curso, cu.creditos, s.codigo as seccion, pa.codigo as periodo, coalesce(a.estado, 'Abierta') as acta, "
                .'(select count(*) from gestion_matriculas.asistencia x where x.id_detalle = d.id_detalle) as clases, '
                ."(select count(*) from gestion_matriculas.asistencia x where x.id_detalle = d.id_detalle and x.estado = 'Falta') as faltas")
            ->get();

        $notas = DB::table('gestion_matriculas.nota as n')
            ->join('gestion_matriculas.componente_evaluacion as ce', 'ce.id_componente', '=', 'n.id_componente')
            ->whereIn('n.id_detalle', $cursos->pluck('id_detalle'))
            ->orderBy('ce.orden')
            ->get(['n.id_detalle', 'ce.nombre', 'ce.peso', 'n.valor'])
            ->groupBy('id_detalle');

        foreach ($cursos as $curso) {
            $curso->componentes = ($notas[$curso->id_detalle] ?? collect())->values();
            $curso->inasistencia = $curso->clases > 0 ? round($curso->faltas / $curso->clases * 100, 1) : 0.0;
            $curso->condicion = $this->condicion($curso->estado, $curso->nota_final);
        }

        return $cursos->groupBy('periodo');
    }

    /**
     * Notas de todos los estudiantes, paginadas y con filtros.
     *
     * @param  array{periodo?: ?int, curso?: ?int, condicion?: ?string, buscar?: ?string}  $filtros
     */
    public function paraDireccion(array $filtros, int $porPagina = 25): LengthAwarePaginator
    {
        $consulta = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'd.id_matricula')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'm.id_estudiante')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 's.id_periodo')
            ->leftJoin('gestion_matriculas.acta_notas as a', 'a.id_seccion', '=', 's.id_seccion')
            ->where('m.estado', '<>', 'Anulada')->where('d.estado', 'Matriculado')
            ->selectRaw("d.id_detalle, d.nota_final, e.codigo_universitario as codigo, concat_ws(' ', p.apellido_paterno, p.apellido_materno, p.nombres) as nombre, "
                ."cu.nombre as curso, s.codigo as seccion, s.id_seccion, pa.codigo as periodo, coalesce(a.estado, 'Abierta') as acta")
            ->orderByDesc('pa.fecha_inicio')->orderBy('cu.nombre')->orderBy('nombre');

        if (! empty($filtros['periodo'])) {
            $consulta->where('s.id_periodo', $filtros['periodo']);
        }
        if (! empty($filtros['curso'])) {
            $consulta->where('s.id_curso_plan', $filtros['curso']);
        }
        if (! empty($filtros['buscar'])) {
            $texto = '%'.mb_strtolower(trim($filtros['buscar'])).'%';
            $consulta->where(fn ($q) => $q->whereRaw('lower(e.codigo_universitario) like ?', [$texto])
                ->orWhereRaw("lower(concat_ws(' ', p.apellido_paterno, p.apellido_materno, p.nombres)) like ?", [$texto]));
        }
        match ($filtros['condicion'] ?? null) {
            'Aprobado' => $consulta->where('d.nota_final', '>=', Catalogos::NOTA_APROBATORIA),
            'Desaprobado' => $consulta->where('d.nota_final', '<', Catalogos::NOTA_APROBATORIA),
            'En curso' => $consulta->whereNull('d.nota_final'),
            default => null,
        };

        return $consulta->paginate($porPagina)->withQueryString();
    }

    public function condicion(string $estado, mixed $notaFinal): string
    {
        if ($estado !== 'Matriculado') {
            return $estado;
        }

        return $notaFinal === null ? 'En curso' : ((float) $notaFinal >= Catalogos::NOTA_APROBATORIA ? 'Aprobado' : 'Desaprobado');
    }
}
