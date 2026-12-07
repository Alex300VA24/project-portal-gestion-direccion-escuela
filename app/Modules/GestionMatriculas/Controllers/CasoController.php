<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Requests\ActualizarCasoRequest;
use App\Modules\GestionMatriculas\Requests\RegistrarCasoRequest;
use App\Modules\GestionMatriculas\Services\CasosNoRegulares;
use App\Modules\GestionMatriculas\Support\Actor;
use App\Modules\GestionMatriculas\Support\Catalogos;
use App\Modules\GestionMatriculas\Support\Periodos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

final class CasoController extends Controller
{
    public function index(Request $request, CasosNoRegulares $casos): View
    {
        $estado = $request->query('estado');
        $filtros = [
            'periodo' => $request->has('periodo') ? ($request->integer('periodo') ?: null) : Periodos::actual(),
            'estado' => in_array($estado, Catalogos::ESTADOS, true) ? $estado : null,
            'curso' => $request->integer('curso') ?: null,
            'veces' => in_array($request->integer('veces'), [2, 3], true) ? $request->integer('veces') : null,
            'buscar' => $request->query('buscar'),
        ];

        return view('modules.gestion-matriculas.coordinacion.casos', [
            'casos' => $casos->paginar($filtros),
            'filtros' => $filtros,
            'periodos' => Periodos::todos(),
            'cursos' => $casos->cursosDelPlan(),
            'motivos' => Catalogos::MOTIVOS,
            'estados' => Catalogos::ESTADOS,
        ]);
    }

    public function store(RegistrarCasoRequest $request, CasosNoRegulares $casos): RedirectResponse
    {
        $actor = Actor::de($request->user());
        $periodo = Periodos::actual();
        abort_if($periodo === null, 409, 'No hay un período académico para registrar el caso.');

        try {
            $casos->registrar($request->validated(), $actor->exigirUsuario(), $periodo);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['codigo' => $e->getMessage()])->withInput();
        }

        return redirect()->route('gestion-matriculas.coordinacion.bitacora', $request->validated('codigo'))
            ->with('status', 'Alumno registrado. Ya puedes iniciar su bitácora.');
    }

    public function update(ActualizarCasoRequest $request, int $caso, CasosNoRegulares $casos): RedirectResponse|JsonResponse
    {
        abort_unless($casos->caso($caso), 404);
        $casos->actualizar($caso, $request->validated());

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Caso actualizado.');
    }

    public function destroy(int $caso, CasosNoRegulares $casos): RedirectResponse
    {
        abort_unless($casos->caso($caso), 404);
        $casos->eliminar($caso);

        return redirect()->route('gestion-matriculas.coordinacion.casos')->with('status', 'Caso eliminado del seguimiento.');
    }

    public function detectar(Request $request, CasosNoRegulares $casos): RedirectResponse
    {
        $periodo = Periodos::actual();
        abort_if($periodo === null, 409, 'No hay un período académico para detectar casos.');
        $nuevos = $casos->detectarDesdeMatricula($periodo, Actor::de($request->user())->exigirUsuario());

        return back()->with('status', $nuevos > 0 ? "Se detectaron {$nuevos} caso(s) nuevo(s) en la matrícula." : 'No hay casos nuevos en la matrícula del período.');
    }
}
