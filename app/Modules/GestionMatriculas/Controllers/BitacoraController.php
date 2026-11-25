<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Requests\EntradaBitacoraRequest;
use App\Modules\GestionMatriculas\Services\AlertasSeguimiento;
use App\Modules\GestionMatriculas\Services\BitacoraCasos;
use App\Modules\GestionMatriculas\Services\CasosNoRegulares;
use App\Modules\GestionMatriculas\Support\Actor;
use App\Modules\GestionMatriculas\Support\Catalogos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BitacoraController extends Controller
{
    public function show(Request $request, CasosNoRegulares $casos, BitacoraCasos $bitacora, ?string $codigo = null): View|RedirectResponse
    {
        if ($codigo === null) {
            $primero = $casos->listar()->first();
            abort_unless($primero, 404, 'Todavía no hay alumnos en matrícula no regular.');

            return redirect()->route('gestion-matriculas.coordinacion.bitacora', $primero->codigo);
        }

        $estudiante = $casos->estudiantePorCodigo($codigo);
        $delEstudiante = $casos->deEstudiante($codigo);
        abort_unless($estudiante && $delEstudiante->isNotEmpty(), 404, 'Ese alumno no está en matrícula no regular.');

        $categoria = in_array($request->query('categoria'), Catalogos::CATEGORIAS, true) ? $request->query('categoria') : null;
        $entradas = $bitacora->deEstudiante($codigo);

        return view('modules.gestion-matriculas.coordinacion.bitacora', [
            'estudiante' => $estudiante,
            'casos' => $delEstudiante,
            'casoElegido' => $delEstudiante->firstWhere('id_caso', $request->integer('caso')) ?? $delEstudiante->first(),
            'entradas' => $categoria ? $entradas->where('categoria', $categoria)->values() : $entradas,
            'resumen' => $bitacora->resumen($entradas),
            'categoria' => $categoria,
            'categorias' => Catalogos::CATEGORIAS,
            'motivos' => Catalogos::MOTIVOS,
            'estados' => Catalogos::ESTADOS,
        ]);
    }

    public function store(EntradaBitacoraRequest $request, string $codigo, CasosNoRegulares $casos, BitacoraCasos $bitacora): RedirectResponse
    {
        $caso = $casos->caso((int) $request->validated('id_caso'));
        abort_unless($caso && $caso->codigo === $codigo, 404);
        $bitacora->agregar($caso->id_caso, $request->validated(), Actor::de($request->user())->exigirUsuario());

        return redirect()->route('gestion-matriculas.coordinacion.bitacora', [$codigo, 'caso' => $caso->id_caso])->with('status', 'Entrada añadida a la bitácora.');
    }

    public function destroy(int $entrada, BitacoraCasos $bitacora): RedirectResponse
    {
        abort_unless($bitacora->existe($entrada), 404);
        $codigo = $bitacora->eliminar($entrada);

        return redirect()->route('gestion-matriculas.coordinacion.bitacora', $codigo)->with('status', 'Entrada eliminada.');
    }

    public function descartarAlerta(Request $request, string $clave, AlertasSeguimiento $alertas): RedirectResponse
    {
        abort_unless(preg_match('/^(sin-seg|sin-cont|rev)-\d+$/', $clave) === 1, 404);
        $alertas->descartar($clave, Actor::de($request->user())->exigirUsuario());

        return back()->with('status', 'Alerta descartada.');
    }
}
