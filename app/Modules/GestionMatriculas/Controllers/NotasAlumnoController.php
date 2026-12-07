<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Services\NotasConsulta;
use App\Modules\GestionMatriculas\Support\Actor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** El alumno consulta sus notas; no las edita. */
final class NotasAlumnoController extends Controller
{
    public function index(Request $request, NotasConsulta $notas): View
    {
        $actor = Actor::de($request->user());
        abort_if($actor->idEstudiante === null, 403, 'Tu cuenta no está registrada como estudiante.');

        $casos = DB::table('gestion_matriculas.caso_no_regular as c')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'c.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 'c.id_periodo')
            ->where('c.id_estudiante', $actor->idEstudiante)->where('c.estado', '<>', 'Regularizado')
            ->get(['cu.nombre as curso', 'c.veces', 'pa.codigo as periodo']);

        return view('modules.gestion-matriculas.alumno.notas', ['periodos' => $notas->delEstudiante($actor->idEstudiante), 'casos' => $casos]);
    }
}
