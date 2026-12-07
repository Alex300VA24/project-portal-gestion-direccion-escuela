<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Services\CasosNoRegulares;
use App\Modules\GestionMatriculas\Services\NotasConsulta;
use App\Modules\GestionMatriculas\Services\NotasSeccion;
use App\Modules\GestionMatriculas\Support\Catalogos;
use App\Modules\GestionMatriculas\Support\Periodos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** La dirección revisa las notas de todos y es la única que reabre un acta cerrada. */
final class NotasDireccionController extends Controller
{
    public function index(Request $request, NotasConsulta $notas, CasosNoRegulares $casos): View
    {
        $condicion = $request->query('condicion');
        $filtros = [
            'periodo' => $request->has('periodo') ? ($request->integer('periodo') ?: null) : Periodos::actual(),
            'curso' => $request->integer('curso') ?: null,
            'condicion' => in_array($condicion, ['Aprobado', 'Desaprobado', 'En curso'], true) ? $condicion : null,
            'buscar' => $request->query('buscar'),
        ];

        return view('modules.gestion-matriculas.coordinacion.notas', [
            'notas' => $notas->paraDireccion($filtros),
            'filtros' => $filtros,
            'periodos' => Periodos::todos(),
            'cursos' => $casos->cursosDelPlan(),
            'notaMinima' => Catalogos::NOTA_APROBATORIA,
        ]);
    }

    public function reabrir(int $seccion, NotasSeccion $notas): RedirectResponse
    {
        abort_unless($notas->seccion($seccion), 404);
        $notas->reabrir($seccion);

        return back()->with('status', 'Acta reabierta. El docente puede corregir las notas.');
    }
}
