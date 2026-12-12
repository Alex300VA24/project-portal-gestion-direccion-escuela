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

        return $this->consultarHorarios(fn (): Collection => DB::table('core.periodo_academico as periodo')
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
            ->whereRaw("upper(s.estado) IN ('ACTIVA', 'ACTIVO')")
            ->where('ad.estado', 'CONFIRMADA')->where('a.tipo_actividad', 'TEORIA')->distinct()
            ->orderBy('periodo.codigo')->orderBy('escuela.nombre')->orderBy('curso.codigo')->orderBy('s.codigo')
            ->get(['periodo.codigo as periodo', 'periodo.id_periodo', 'escuela.id_escuela', 'escuela.nombre as escuela', 'curso.codigo as curso', 's.codigo as seccion', 's.id_seccion', 'docente.id_docente']));
    }

    /** Verifica si un docente dicta teoría confirmada en la sección del período. */
    public function esConsejeroDeSeccion(int $docente, int $seccion, int $periodo): bool
    {
        return $this->consultarHorarios(fn (): bool => DB::table('core.seccion as s')
            ->join('gestion_horarios.actividad_academica as a', 'a.id_seccion', '=', 's.id_seccion')
            ->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
            ->where('s.id_seccion', $seccion)
            ->where('s.id_periodo', $periodo)
            ->whereRaw("upper(s.estado) IN ('ACTIVA', 'ACTIVO')")
            ->where('ad.id_docente', $docente)
            ->where('ad.estado', 'CONFIRMADA')
            ->where('a.tipo_actividad', 'TEORIA')
            ->exists()) ?? false;
    }

    /** Indica si el docente mantiene carga de teoría confirmada en el período activo (null si Horarios no responde). */
    public function tieneTeoriaConfirmadaEnPeriodo(int $docente, int $periodo): ?bool
    {
        $hoy = now('America/Lima')->toDateString();

        return $this->consultarHorarios(fn (): bool => DB::table('core.periodo_academico as periodo')
            ->join('core.seccion as s', 's.id_periodo', '=', 'periodo.id_periodo')
            ->join('gestion_horarios.actividad_academica as a', 'a.id_seccion', '=', 's.id_seccion')
            ->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
            ->join('core.docente as docente', 'docente.id_docente', '=', 'ad.id_docente')
            ->where('periodo.id_periodo', $periodo)
            ->where('periodo.estado', 'Activo')
            ->where('periodo.fecha_inicio', '<=', $hoy)
            ->where('periodo.fecha_fin', '>=', $hoy)
            ->where('docente.id_docente', $docente)
            ->where('docente.estado', 'Activo')
            ->where('ad.estado', 'CONFIRMADA')
            ->where('a.tipo_actividad', 'TEORIA')
            ->whereRaw("upper(s.estado) IN ('ACTIVA', 'ACTIVO')")
            ->exists());
    }

    /** Bloques semanales de clases confirmadas del docente en el período (null si Horarios no responde). */
    public function bloquesClaseDocente(int $docente, int $periodo): ?Collection
    {
        return $this->consultarHorarios(fn (): Collection => DB::table('gestion_horarios.actividad_academica as a')
            ->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
            ->join('core.seccion as s', 's.id_seccion', '=', 'a.id_seccion')
            ->where('ad.id_docente', $docente)
            ->where('ad.estado', 'CONFIRMADA')
            ->where('s.id_periodo', $periodo)
            ->whereRaw("upper(s.estado) IN ('ACTIVA', 'ACTIVO')")
            ->get(['a.id_seccion', 'a.tipo_actividad', 'a.dia_semana', 'a.hora_inicio', 'a.hora_fin']));
    }

    /**
     * Ejecuta lecturas hacia Horarios aislando posibles errores 42P01/42501 en SAVEPOINT
     * para no abortar transacciones PostgreSQL en curso.
     *
     * @template T
     *
     * @param  callable(): T  $consulta
     * @return ?T
     */
    private function consultarHorarios(callable $consulta): mixed
    {
        try {
            if (DB::transactionLevel() > 0) {
                return DB::transaction($consulta);
            }

            return $consulta();
        } catch (QueryException $error) {
            if (! in_array($error->getCode(), ['42P01', '42501'], true)) {
                throw $error;
            }
            report($error);

            return null;
        }
    }
}
