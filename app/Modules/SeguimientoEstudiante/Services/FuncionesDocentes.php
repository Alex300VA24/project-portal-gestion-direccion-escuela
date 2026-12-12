<?php

namespace App\Modules\SeguimientoEstudiante\Services;

use App\Shared\Services\Integraciones\HorariosParaSeguimiento;
use Illuminate\Support\Facades\DB;

final class FuncionesDocentes
{
    public function __construct(private readonly HorariosParaSeguimiento $horarios) {}

    public function consultar(int $persona): array
    {
        $hoy = now('America/Lima')->toDateString();
        $tutoria = DB::table('core.periodo_academico as periodo')
            ->where('periodo.estado', 'Activo')->where('periodo.fecha_inicio', '<=', $hoy)
            ->where('periodo.fecha_fin', '>=', $hoy)
            ->join('seguimiento_estudiante.tutor_habilitado as h', 'h.id_periodo', '=', 'periodo.id_periodo')
            ->join('core.docente as docente', 'docente.id_docente', '=', 'h.id_docente')
            ->join('core.escuela_profesional as escuela', 'escuela.id_escuela', '=', 'h.id_escuela')
            ->where('docente.id_persona', $persona)->where('docente.estado', 'Activo')
            ->whereNotExists(DB::table('seguimiento_estudiante.coordinacion_ambito as c')
                ->whereColumn('c.id_persona', 'docente.id_persona')->whereColumn('c.id_escuela', 'h.id_escuela')
                ->whereColumn('c.id_periodo', 'h.id_periodo'))
            ->orderBy('periodo.codigo')->orderBy('escuela.nombre')->get(['periodo.codigo as periodo', 'escuela.nombre as escuela']);

        $teoria = $this->horarios->seccionesTeoriaConfirmadas($persona);

        return compact('tutoria', 'teoria');
    }
}
