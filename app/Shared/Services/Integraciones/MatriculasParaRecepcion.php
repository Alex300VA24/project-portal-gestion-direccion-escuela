<?php

namespace App\Shared\Services\Integraciones;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lectura de matrículas para la recepción de lotes de Secretaría (Seguimiento al Estudiante).
 *
 * Seguimiento al Estudiante no consulta el esquema gestion_matriculas por su cuenta: la regla de módulos
 * dice que el código que cruza esquemas vive en app/Shared. Este lector concentra esas lecturas, solo de
 * consulta, y deja al módulo sin referencias a tablas ajenas.
 */
final class MatriculasParaRecepcion
{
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
}
