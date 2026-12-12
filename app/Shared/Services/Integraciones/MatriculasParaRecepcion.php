<?php

namespace App\Shared\Services\Integraciones;

use App\Modules\GestionMatriculas\Services\NotasSeccion;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Puente de integración entre Matricular no Regular y Seguimiento al Estudiante.
 *
 * Seguimiento al Estudiante no consulta el esquema gestion_matriculas por su cuenta: la regla de
 * módulos dice que el código que cruza esquemas vive en app/Shared.
 */
final class MatriculasParaRecepcion
{
    public function __construct(private readonly NotasSeccion $notasSeccion) {}

    /** Detalles de matrícula no anuladas del ámbito (escuela y período), unidos a estudiante, sección y curso. */
    public function detalles(int $escuela, int $periodo): Builder
    {
        return DB::table('gestion_matriculas.matricula_detalle as detalle')
            ->join('gestion_matriculas.matricula as matricula', 'matricula.id_matricula', '=', 'detalle.id_matricula')
            ->join('core.estudiante as estudiante', 'estudiante.id_estudiante', '=', 'matricula.id_estudiante')
            ->join('core.seccion as seccion', 'seccion.id_seccion', '=', 'detalle.id_seccion')
            ->join('core.curso_plan as plan', 'plan.id_curso_plan', '=', 'seccion.id_curso_plan')
            ->join('core.plan_estudios as plan_escuela', 'plan_escuela.id_plan', '=', 'plan.id_plan')
            ->join('core.curso as curso', 'curso.id_curso', '=', 'plan.id_curso')
            ->where('matricula.estado', '<>', 'Anulada')
            ->where('estudiante.id_escuela', $escuela)->where('plan_escuela.id_escuela', $escuela)
            ->where('matricula.id_periodo', $periodo)->where('seccion.id_periodo', $periodo);
    }

    /** Detalles no anulados expuestos desde la vista de recepción de Matrículas. */
    public function detallesDeCorte(int $escuela, int $periodo): Builder
    {
        return DB::table('gestion_matriculas.v_detalle_matricula_no_anulada as detalle')
            ->join('core.estudiante as estudiante', 'estudiante.id_estudiante', '=', 'detalle.id_estudiante')
            ->join('core.seccion as seccion', 'seccion.id_seccion', '=', 'detalle.id_seccion')
            ->join('core.curso_plan as plan', 'plan.id_curso_plan', '=', 'seccion.id_curso_plan')
            ->join('core.plan_estudios as plan_escuela', 'plan_escuela.id_plan', '=', 'plan.id_plan')
            ->join('core.curso as curso', 'curso.id_curso', '=', 'plan.id_curso')
            ->where('estudiante.id_escuela', $escuela)->where('plan_escuela.id_escuela', $escuela)
            ->where('detalle.id_periodo', $periodo)->where('seccion.id_periodo', $periodo);
    }

    /**
     * Componentes de evaluación de las secciones indicadas, con el nombre recibido.
     *
     * @param  list<int>  $secciones
     * @param  list<string>  $nombres
     * @return Collection<int, object{id_componente:int,id_seccion:int,nombre:string}>
     */
    public function componentes(array $secciones, array $nombres): Collection
    {
        return DB::table('gestion_matriculas.componente_evaluacion')
            ->whereIn('id_seccion', $secciones)
            ->whereIn('nombre', $nombres)
            ->get(['id_componente', 'id_seccion', 'nombre']);
    }

    /** Componentes de evaluación expuestos por período desde la vista de Matrículas. */
    public function componentesDePeriodo(int $periodo, array $secciones, array $nombres): Collection
    {
        return DB::table('gestion_matriculas.v_componente_evaluacion_seccion')
            ->where('id_periodo', $periodo)
            ->whereIn('id_seccion', $secciones)
            ->whereIn('nombre', $nombres)
            ->get(['id_componente', 'id_seccion', 'nombre'])
            ->keyBy(fn (stdClass $c) => serialize([$c->id_seccion, $c->nombre]));
    }

    /** Notas registradas en Matrículas para conciliación. */
    public function notasOficiales(array $detalles, array $componentes): Collection
    {
        return DB::table('gestion_matriculas.v_nota_para_recepcion')
            ->whereIn('id_detalle', $detalles)
            ->whereIn('id_componente', $componentes)
            ->get()
            ->keyBy(fn (stdClass $nota) => $nota->id_detalle.'-'.$nota->id_componente);
    }

    /** Aplica y recalcula notas en Matrículas respetando las reglas de acta abierta. */
    public function guardarNotas(int $seccion, array $notas, int $usuario): int
    {
        return $this->notasSeccion->guardar($seccion, $notas, $usuario);
    }

    /** Bloquea edición concurrente de notas y actas al confirmar un lote excepcional de notas. */
    public function bloquearNotasYActas(): void
    {
        DB::statement('LOCK TABLE gestion_matriculas.nota, gestion_matriculas.acta_notas IN SHARE ROW EXCLUSIVE MODE');
    }

    /** Resumen académico oficial de un estudiante en escuela/período desde Matrículas. */
    public function resumenEstudiante(int $escuela, int $periodo, int $estudiante): array
    {
        $fechaInicio = DB::table('core.periodo_academico')->where('id_periodo', $periodo)->value('fecha_inicio');
        $matriculas = $this->detallesDeCorte($escuela, $periodo)
            ->where('detalle.id_estudiante', $estudiante)
            ->where('detalle.estado_detalle', 'Matriculado')
            ->get(['detalle.id_detalle', 'detalle.id_seccion', 'plan.id_curso_plan', 'curso.creditos']);

        $historialPrevio = $fechaInicio
            ? DB::table('gestion_matriculas.v_historial_academico as h')
                ->join('core.periodo_academico as ph', 'ph.id_periodo', '=', 'h.id_periodo')
                ->where('h.id_estudiante', $estudiante)
                ->where('ph.fecha_inicio', '<', $fechaInicio)
                ->get(['h.id_curso_plan', 'h.creditos', 'h.nota_final', 'h.condicion'])
            : collect();

        $secciones = $matriculas->pluck('id_seccion')->all();
        $vecesPorSeccion = [];
        foreach ($matriculas as $fila) {
            $vecesPorSeccion[(int) $fila->id_seccion] = 1 + $historialPrevio
                ->where('id_curso_plan', $fila->id_curso_plan)
                ->where('condicion', 'Desaprobado')
                ->count();
        }

        $aprobados = (float) $historialPrevio->where('condicion', 'Aprobado')->unique('id_curso_plan')->sum('creditos');
        $desaprobados = (float) $historialPrevio->where('condicion', 'Desaprobado')->sum('creditos');
        $conNota = $historialPrevio->whereNotNull('nota_final');
        $creditosConNota = (float) $conNota->sum('creditos');
        $promedioPrevio = $creditosConNota > 0
            ? round($conNota->sum(fn ($h) => (float) $h->nota_final * (float) $h->creditos) / $creditosConNota, 2)
            : null;

        return [
            'secciones_oficiales' => $secciones,
            'veces_oficiales' => $vecesPorSeccion,
            'creditos_aprobados_previos' => $aprobados,
            'creditos_desaprobados_previos' => $desaprobados,
            'promedio_previo' => $promedioPrevio,
        ];
    }

    /** Detalles vigentes al corte institucional para evaluación SAT en Matrículas. */
    public function detallesVigentesAlCorte(int $escuela, int $periodo, string $corte, ?int $estudiante = null): Collection
    {
        return DB::table('gestion_matriculas.v_detalle_matricula_no_anulada as d')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'd.id_estudiante')
            ->join('core.seccion as s', 's.id_seccion', '=', 'd.id_seccion')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.plan_estudios as plan', 'plan.id_plan', '=', 'cp.id_plan')
            ->join('gestion_matriculas.matricula_detalle as md', 'md.id_detalle', '=', 'd.id_detalle')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'md.id_matricula')
            ->where('e.id_escuela', $escuela)
            ->where('plan.id_escuela', $escuela)
            ->where('s.id_periodo', $periodo)
            ->where('d.id_periodo', $periodo)
            ->when($estudiante !== null, fn ($q) => $q->where('d.id_estudiante', $estudiante))
            ->whereRaw("(m.registrada_en AT TIME ZONE 'America/Lima')::date <= ?", [$corte])
            ->where(fn ($q) => $q->where('d.estado_detalle', 'Matriculado')
                ->orWhereRaw("(d.retirado_en AT TIME ZONE 'America/Lima')::date > ?", [$corte]))
            ->orderBy('d.id_detalle')
            ->get(['d.id_detalle', 'd.id_estudiante', 'd.id_seccion', 'cp.id_curso_plan']);
    }

    /** Notas registradas en Matrículas dentro de la ventana de vigencia del corte. */
    public function notasEnRangoPorDetalle(int $detalle, int $seccion, string $desde, string $hasta): Collection
    {
        return DB::table('gestion_matriculas.nota as n')
            ->join('gestion_matriculas.componente_evaluacion as c', 'c.id_componente', '=', 'n.id_componente')
            ->where('n.id_detalle', $detalle)
            ->where('c.id_seccion', $seccion)
            ->whereRaw("(n.registrado_en AT TIME ZONE 'America/Lima')::date BETWEEN ? AND ?", [$desde, $hasta])
            ->orderBy('n.id_componente')
            ->get(['c.nombre', 'c.id_componente', 'n.valor', 'n.registrado_en']);
    }

    /** Consolidado de asistencias registradas en Matrículas cuando existen sesiones marcadas. */
    public function asistenciaOficialPorDetalle(int $detalle): ?object
    {
        $fila = DB::table('gestion_matriculas.asistencia')
            ->where('id_detalle', $detalle)
            ->selectRaw("count(*) as total, count(*) filter (where estado = 'Falta') as faltas")
            ->first();

        if (! $fila || (int) $fila->total <= 0) {
            return null;
        }

        return (object) ['total' => (int) $fila->total, 'faltas' => (int) $fila->faltas];
    }

    /** Historial académico en períodos estrictamente anteriores al objetivo, por código exacto de curso. */
    public function historialPrevioPorCurso(int $estudiante, string $fechaInicioObjetivo): Collection
    {
        return DB::table('gestion_matriculas.v_historial_academico as h')
            ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'h.id_periodo')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'h.id_curso_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('h.id_estudiante', $estudiante)
            ->where('p.fecha_inicio', '<', $fechaInicioObjetivo)
            ->orderBy('p.fecha_inicio')
            ->orderBy('h.id_periodo')
            ->get([
                'c.codigo as codigo_curso',
                'c.nombre as nombre_curso',
                'c.creditos',
                'p.id_periodo',
                'p.codigo as periodo_codigo',
                'p.estado as periodo_estado',
                'p.fecha_inicio',
                'h.nota_final',
                'h.condicion',
            ]);
    }

    /** Notas finales y créditos del período actual para construir situacion_academica sin inventar ceros. */
    public function notasFinalesPeriodo(int $escuela, int $periodo, int $estudiante): Collection
    {
        return $this->detallesDeCorte($escuela, $periodo)
            ->join('gestion_matriculas.matricula_detalle as md', 'md.id_detalle', '=', 'detalle.id_detalle')
            ->where('detalle.id_estudiante', $estudiante)
            ->where('detalle.estado_detalle', 'Matriculado')
            ->get(['md.id_detalle', 'md.nota_final', 'curso.creditos']);
    }

    /** Verifica si el estudiante figura con matrícula activa en el período dentro de Matrículas. */
    public function estaMatriculadoEnPeriodo(int $escuela, int $periodo, int $estudiante): bool
    {
        return $this->detallesDeCorte($escuela, $periodo)
            ->where('detalle.id_estudiante', $estudiante)
            ->where('detalle.estado_detalle', 'Matriculado')
            ->exists();
    }

    /** Verifica si el estudiante figura matriculado en la sección específica del período. */
    public function estaMatriculadoEnSeccion(int $escuela, int $periodo, int $estudiante, int $seccion): bool
    {
        return $this->detallesDeCorte($escuela, $periodo)
            ->where('detalle.id_estudiante', $estudiante)
            ->where('detalle.id_seccion', $seccion)
            ->where('detalle.estado_detalle', 'Matriculado')
            ->exists();
    }
}
