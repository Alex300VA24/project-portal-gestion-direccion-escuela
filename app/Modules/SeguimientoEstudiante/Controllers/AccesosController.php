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

        $cuentas = DB::table('users as u')
            ->leftJoin('seguimiento_estudiante.identidad_cuenta as ic', 'ic.id_usuario', '=', 'u.id')
            ->leftJoin('seguridad.usuario as su', 'su.id_persona', '=', 'ic.id_persona')
            ->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.email', 'ic.id_persona', 'su.estado as estado_institucional']);
        $escuelas = DB::table('core.escuela_profesional')->where('estado', 'Activo')
            ->orderBy('nombre')->get(['id_escuela', 'codigo', 'nombre']);
        $periodos = DB::table('core.periodo_academico')
            ->orderByDesc('fecha_inicio')->get(['id_periodo', 'codigo', 'estado']);
        $coordinaciones = DB::table('seguimiento_estudiante.coordinacion_ambito as ca')
            ->join('core.escuela_profesional as e', 'e.id_escuela', '=', 'ca.id_escuela')
            ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'ca.id_periodo')
            ->join('core.persona as per', 'per.id_persona', '=', 'ca.id_persona')
            ->orderBy('e.nombre')->orderByDesc('p.fecha_inicio')
            ->get(['e.nombre as escuela', 'p.codigo as periodo', 'per.nombres', 'per.apellido_paterno', 'per.apellido_materno', 'ca.id_escuela', 'ca.id_periodo']);

        return view('modules.seguimiento-estudiante.accesos', compact(
            'cuenta', 'revision', 'historial', 'persona', 'ambitos', 'cuentas', 'escuelas', 'periodos', 'coordinaciones',
        ));
    }

    public function guardar(Request $request, GestionAccesos $gestion): RedirectResponse
    {
        $this->identidad->personaVinculada($request->user());
        $datos = $request->validate([
            'cuenta' => ['required', 'integer', 'exists:users,id'],
            'tipo' => ['required', Rule::in(['identidad', ...array_keys(GestionAccesos::AMBITOS)]),
                Rule::when($request->input('accion') === 'relevo', ['in:coordinacion'])],
            'accion' => ['required', Rule::in(['alta', 'baja', 'relevo'])],
            'escuela' => ['exclude_if:tipo,identidad', 'required', 'integer', 'exists:pgsql.core.escuela_profesional,id_escuela'],
            'periodo' => ['exclude_if:tipo,identidad', 'required', 'integer', 'exists:App\Shared\Models\Core\PeriodoAcademico,id_periodo'],
            'revision' => ['required', 'integer', 'min:0'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
            'respaldo' => [
                Rule::requiredIf($request->input('accion') === 'relevo'),
                'nullable', 'string', 'min:3', 'max:255',
            ],
        ]);
        $gestion->cambiar($request->user(), $datos);

        return redirect()->route('seguimiento-estudiante.accesos.index', ['cuenta' => $datos['cuenta']])
            ->with('status', 'Cambio de acceso registrado.');
    }
}
