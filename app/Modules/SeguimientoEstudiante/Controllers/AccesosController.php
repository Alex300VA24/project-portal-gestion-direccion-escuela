<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SeguimientoEstudiante\Services\GestionAccesos;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class AccesosController extends Controller
{
    public function __construct(private readonly SeguimientoEstudianteService $identidad) {}

    public function index(Request $request, GestionAccesos $gestion): View
    {
        $this->identidad->personaVinculada($request->user());
        $cuenta = $request->validate(['cuenta' => ['nullable', 'integer', 'exists:users,id']])['cuenta'] ?? null;
        $historial = DB::table(GestionAccesos::HISTORIAL)->where('cuenta', $cuenta)
            ->orderByDesc('revision')->paginate(20)->withQueryString();
        $revision = (int) DB::table(GestionAccesos::HISTORIAL)->where('cuenta', $cuenta)->max('revision');

        $persona = DB::table('seguimiento_estudiante.identidad_cuenta')->where('id_usuario', $cuenta)->value('id_persona');
        $ambitos = $gestion->ambitosDe($persona);

        return view('modules.seguimiento-estudiante.accesos', compact('cuenta', 'revision', 'historial', 'persona', 'ambitos'));
    }

    public function guardar(Request $request, GestionAccesos $gestion): RedirectResponse
    {
        $this->identidad->personaVinculada($request->user());
        $datos = $request->validate([
            'cuenta' => ['required', 'integer', 'exists:users,id'],
            'tipo' => ['required', Rule::in(['identidad', ...array_keys(GestionAccesos::AMBITOS)])],
            'accion' => ['required', Rule::in(['alta', 'baja'])],
            'escuela' => ['exclude_if:tipo,identidad', 'required', 'integer', 'exists:pgsql.core.escuela_profesional,id_escuela'],
            'periodo' => ['exclude_if:tipo,identidad', 'required', 'integer', 'exists:App\Shared\Models\Core\PeriodoAcademico,id_periodo'],
            'revision' => ['required', 'integer', 'min:0'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $gestion->cambiar($request->user(), $datos);

        return redirect()->route('seguimiento-estudiante.accesos.index', ['cuenta' => $datos['cuenta']])
            ->with('status', 'Cambio de acceso registrado.');
    }
}
