<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SeguimientoEstudiante\Requests\AsignacionTutoriaRequest;
use App\Modules\SeguimientoEstudiante\Requests\CatalogoCausasTutoriaRequest;
use App\Modules\SeguimientoEstudiante\Services\GestionAccesos;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionAutomaticaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CambioTutorService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CanalizacionService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CausasAsignacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class AsignacionTutoriaController extends Controller
{
    public function index(Request $request, SeguimientoEstudianteService $seguimiento, AsignacionTutoriaService $asignaciones): View
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $ambitos = $asignaciones->ambitos($persona)->orderBy('escuela.nombre')->orderBy('periodo.codigo')
            ->get(['ambito.id_escuela', 'ambito.id_periodo', 'escuela.nombre as escuela', 'periodo.codigo as periodo']);

        return view('modules.seguimiento-estudiante.asignaciones.ambitos', compact('ambitos'));
    }

    public function mostrar(
        Request $request,
        SeguimientoEstudianteService $seguimiento,
        AsignacionTutoriaService $asignaciones,
        CausasAsignacionService $causas,
        AsignacionAutomaticaService $automatica,
        CanalizacionService $canalizacion,
        string $escuela,
        string $periodo,
    ): View {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());

        $ambito = $asignaciones->consultar($persona, $idEscuela, $idPeriodo);
        $catalogo = $causas->consultar($idEscuela, $idPeriodo);
        $vigente = $catalogo['versiones'][$catalogo['activa']] ?? null;
        $propuestaAuto = $automatica->propuesta($persona, $idEscuela, $idPeriodo);
        $pendientesCanalizacion = $canalizacion->pendientesEnAmbito($persona, $idEscuela, $idPeriodo);
        $cambiosTutor = DB::table(CambioTutorService::TABLA.' as c')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->where('e.id_escuela', $idEscuela)
            ->where('c.id_periodo', $idPeriodo)
            ->where('c.estado', 'Pendiente')
            ->orderByDesc('c.id')
            ->get(['c.*', 'e.codigo_universitario']);

        return view('modules.seguimiento-estudiante.asignaciones.estudiantes', $ambito + compact(
            'idEscuela', 'idPeriodo', 'vigente', 'propuestaAuto', 'pendientesCanalizacion', 'cambiosTutor',
        ));
    }

    public function guardar(AsignacionTutoriaRequest $request, AsignacionTutoriaService $asignaciones, string $escuela, string $periodo): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $request->persona();
        $datos = $request->validated();
        $asignaciones->asignar($persona, $request->user()->getKey(), $idEscuela, $idPeriodo, $datos);

        return redirect()->route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo])
            ->with('status', 'Asignación de tutoría guardada.');
    }

    public function finalizar(AsignacionTutoriaRequest $request, AsignacionTutoriaService $asignaciones, CausasAsignacionService $causas, string $escuela, string $periodo): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $request->persona();
        $datos = $request->validated();
        $asignaciones->finalizar($persona, $request->user()->getKey(), $idEscuela, $idPeriodo, $datos, $causas);

        return redirect()->route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo])
            ->with('status', 'Cierre de la asignación registrado. Las solicitudes abiertas siguen pendientes.');
    }

    public function tutores(Request $request, SeguimientoEstudianteService $seguimiento, AsignacionTutoriaService $asignaciones, string $escuela, string $periodo): View
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $asignaciones->docentesParaHabilitacion($persona, $idEscuela, $idPeriodo);

        return view('modules.seguimiento-estudiante.asignaciones.tutores', $datos + compact('idEscuela', 'idPeriodo'));
    }

    public function habilitarTutor(Request $request, SeguimientoEstudianteService $seguimiento, GestionAccesos $accesos, string $escuela, string $periodo): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'id_docente' => ['required', 'integer', 'min:1'],
            'accion' => ['required', 'in:alta,baja'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
            'respaldo' => ['nullable', 'string', 'max:255'],
        ]);

        $accesos->habilitarTutorDesdeCoordinacion(
            actor: $request->user(),
            personaCoordinador: $persona,
            escuela: $idEscuela,
            periodo: $idPeriodo,
            idDocente: (int) $datos['id_docente'],
            habilitar: $datos['accion'] === 'alta',
            motivo: $datos['motivo'],
            respaldo: $datos['respaldo'] ?? null,
        );

        return redirect()->route('seguimiento-estudiante.asignaciones.tutores', [$idEscuela, $idPeriodo])
            ->with('status', $datos['accion'] === 'alta' ? 'Docente habilitado para tutoría en el período.' : 'Habilitación tutorial retirada en el período.');
    }

    public function configuracion(Request $request, SeguimientoEstudianteService $seguimiento, AsignacionAutomaticaService $automatica, string $escuela, string $periodo): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'asignacion_automatica' => ['required', 'boolean'],
            'capacidad_tutor' => ['required', 'integer', 'between:1,100'],
            'plazo_derivacion_dias' => ['required', 'integer', 'between:1,90'],
            'revision' => ['required', 'integer', 'min:0'],
        ]);

        $automatica->actualizarConfiguracion(
            $persona,
            $request->user()->getKey(),
            $idEscuela,
            $idPeriodo,
            (bool) $datos['asignacion_automatica'],
            (int) $datos['capacidad_tutor'],
            (int) $datos['plazo_derivacion_dias'],
            (int) $datos['revision'],
        );

        return redirect()->route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo])
            ->with('status', 'Configuración de asignación y derivación guardada.');
    }

    public function confirmarAutomatica(Request $request, SeguimientoEstudianteService $seguimiento, AsignacionAutomaticaService $automatica, string $escuela, string $periodo): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate(['firma' => ['nullable', 'string', 'size:64']]);
        $res = $automatica->ejecutarConfirmada($persona, $request->user()->getKey(), $idEscuela, $idPeriodo, $datos['firma'] ?? null);

        return redirect()->route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo])
            ->with('status', "Asignación automática aplicada: {$res['aplicadas']} estudiante(s).");
    }

    public function canalizarCaso(Request $request, SeguimientoEstudianteService $seguimiento, CanalizacionService $canalizacion, string $escuela, string $periodo, int $caso): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $canalizacion->canalizar($persona, $idEscuela, $idPeriodo, $caso);

        return redirect()->route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo])
            ->with('status', 'Caso canalizado hacia Tutoría.');
    }

    public function resolverCambioTutor(Request $request, SeguimientoEstudianteService $seguimiento, CambioTutorService $cambios, string $escuela, string $periodo, int $cambio): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'decision' => ['required', 'in:Aprobada,Rechazada'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
            'id_docente' => ['nullable', 'integer', 'min:1'],
        ]);

        $cambios->resolver(
            $request->user(),
            $persona,
            $idEscuela,
            $idPeriodo,
            $cambio,
            $datos['decision'],
            $datos['motivo'],
            isset($datos['id_docente']) ? (int) $datos['id_docente'] : null,
        );

        return redirect()->route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo])
            ->with('status', 'Solicitud de cambio de tutor resuelta.');
    }

    public function catalogo(Request $request, SeguimientoEstudianteService $seguimiento, AsignacionTutoriaService $asignaciones, CausasAsignacionService $causas, string $escuela, string $periodo): View
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $seguimiento->personaVinculada($request->user());
        $ambito = $asignaciones->ambitos($persona)->where('ambito.id_escuela', $idEscuela)->where('ambito.id_periodo', $idPeriodo)
            ->first(['escuela.nombre as escuela', 'periodo.codigo as periodo']);
        abort_if($ambito === null, 404);

        $catalogo = $causas->consultar($idEscuela, $idPeriodo);
        $versiones = collect($catalogo['versiones'])->sortByDesc('revision');
        $filas = $versiones->first()['causas'] ?? [];
        if (count($filas) < 30) {
            $filas[] = ['codigo' => '', 'nombre' => '', 'efecto' => 'FINALIZAR', 'habilitada' => true];
        }

        return view('modules.seguimiento-estudiante.asignaciones.causas', compact('ambito', 'idEscuela', 'idPeriodo', 'catalogo', 'versiones', 'filas'));
    }

    public function guardarCatalogo(CatalogoCausasTutoriaRequest $request, CausasAsignacionService $causas, string $escuela, string $periodo): RedirectResponse
    {
        [$idEscuela, $idPeriodo] = $this->ids($escuela, $periodo);
        $persona = $request->persona();
        $datos = $request->validated();
        $causas->guardar($persona, $request->user()->getKey(), $idEscuela, $idPeriodo, $datos);

        return redirect()->route('seguimiento-estudiante.asignaciones.causas', [$idEscuela, $idPeriodo])
            ->with('status', 'Versión del catálogo registrada.');
    }

    private function ids(string $escuela, string $periodo): array
    {
        $opciones = ['options' => ['min_range' => 1]];
        $idEscuela = filter_var($escuela, FILTER_VALIDATE_INT, $opciones);
        $idPeriodo = filter_var($periodo, FILTER_VALIDATE_INT, $opciones);
        abort_if($idEscuela === false || $idPeriodo === false, 404);

        return [$idEscuela, $idPeriodo];
    }
}
