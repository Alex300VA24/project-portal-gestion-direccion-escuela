<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Services\AlertasSeguimiento;
use App\Modules\GestionMatriculas\Services\CasosNoRegulares;
use App\Modules\GestionMatriculas\Support\Periodos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PanelController extends Controller
{
    /** Cada rol entra a su propia pantalla. */
    public function entrada(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        return match (true) {
            $usuario->hasAnyRole(['director_escuela', 'secretaria']) => redirect()->route('gestion-matriculas.coordinacion.index'),
            $usuario->hasRole('profesor') => redirect()->route('gestion-matriculas.profesor.secciones'),
            $usuario->hasRole('alumno') => redirect()->route('gestion-matriculas.alumno.notas'),
            default => abort(403, 'Tu rol no tiene acceso a Matricular no Regular.'),
        };
    }

    public function coordinacion(CasosNoRegulares $casos, AlertasSeguimiento $alertas): View
    {
        $periodo = Periodos::actual();
        $delPeriodo = $casos->listar(['periodo' => $periodo]);

        return view('modules.gestion-matriculas.coordinacion.inicio', [
            'periodo' => Periodos::codigo($periodo),
            'resumen' => [
                'total' => $delPeriodo->count(),
                'riesgo' => $delPeriodo->where('estado', 'Riesgo alto')->count(),
                'sin_contacto' => $delPeriodo->where('estado', 'Sin contacto')->count(),
                'regularizados' => $delPeriodo->where('estado', 'Regularizado')->count(),
            ],
            'alertas' => $alertas->pendientes($periodo),
            'prioritarios' => $delPeriodo->whereIn('estado', ['Riesgo alto', 'Sin contacto'])->take(6),
            'porCurso' => array_slice($casos->porCurso($delPeriodo), 0, 6),
        ]);
    }
}
