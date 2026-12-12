<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SeguimientoEstudiante\Services\Consejeria\AgendaConsejeriaService;
use App\Modules\SeguimientoEstudiante\Services\Consejeria\ConsejeriaService;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Shared\Services\Integraciones\HorariosParaSeguimiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class ConsejeriaController extends Controller
{
    public function __construct(
        private readonly SeguimientoEstudianteService $identidad,
        private readonly HorariosParaSeguimiento $horarios,
    ) {}

    public function index(Request $request, AgendaConsejeriaService $agenda): View
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $secciones = $this->horarios->seccionesTeoriaConfirmadas($persona);
        $docente = DB::table('core.docente')->where('id_persona', $persona)->where('estado', 'Activo')->first(['id_docente']);
        $estudiante = DB::table('core.estudiante')->where('id_persona', $persona)->where('estado', 'Activo')->first(['id_estudiante', 'id_escuela']);

        $bloques = collect();
        $turnos = ['disponible' => true, 'motivo' => null, 'turnos' => []];
        $solicitudesDocente = collect();
        $grupales = collect();
        if ($docente !== null && $secciones === null) {
            $turnos = [
                'disponible' => false,
                'motivo' => 'No es posible acreditar disponibilidad horaria porque Horarios no está disponible.',
                'turnos' => [],
            ];
        } elseif ($docente !== null && $secciones->isNotEmpty()) {
            $periodo = (int) $secciones->first()->id_periodo;
            $bloques = DB::table(AgendaConsejeriaService::DISPONIBILIDAD)
                ->where(['id_docente' => $docente->id_docente, 'id_periodo' => $periodo, 'activa' => true])
                ->orderBy('dia_semana')->orderBy('hora_inicio')->get();
            $turnos = $agenda->turnosDisponibles((int) $docente->id_docente, $periodo, now('America/Lima')->toDateString(), 7);
            $solicitudesDocente = DB::table('seguimiento_estudiante.solicitud_estudiante as s')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 's.id_estudiante')
                ->where('s.tipo', 'Consejeria')
                ->whereIn('s.id_seccion', $secciones->pluck('id_seccion')->all())
                ->orderByDesc('s.id_solicitud')
                ->limit(30)
                ->get(['s.*', 'e.codigo_universitario']);
            $grupales = DB::table('seguimiento_estudiante.consejeria_grupal')
                ->where(['id_docente' => $docente->id_docente, 'id_periodo' => $periodo])
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        }

        $solicitudesEstudiante = $estudiante !== null
            ? DB::table('seguimiento_estudiante.solicitud_estudiante')->where(['id_estudiante' => $estudiante->id_estudiante, 'tipo' => 'Consejeria'])
                ->orderByDesc('id_solicitud')->limit(20)->get()
            : collect();

        return view('modules.seguimiento-estudiante.consejeria.index', compact(
            'secciones', 'docente', 'estudiante', 'bloques', 'turnos', 'solicitudesDocente', 'solicitudesEstudiante', 'grupales',
        ));
    }

    public function guardarDisponibilidad(Request $request, AgendaConsejeriaService $agenda): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $docente = DB::table('core.docente')->where('id_persona', $persona)->where('estado', 'Activo')->firstOrFail(['id_docente']);
        $datos = $request->validate([
            'id_periodo' => ['required', 'integer', 'exists:App\Shared\Models\Core\PeriodoAcademico,id_periodo'],
            'dia_semana' => ['required', 'in:LUNES,MARTES,MIERCOLES,JUEVES,VIERNES,SABADO'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'duracion_minutos' => ['required', 'integer', 'in:15,30,45,60'],
            'modalidad' => ['nullable', 'string', 'max:30'],
            'lugar' => ['nullable', 'string', 'max:200'],
        ]);

        $agenda->registrarBloque($persona, (int) $docente->id_docente, (int) $datos['id_periodo'], $datos);

        return back()->with('status', 'Franja de consejería registrada.');
    }

    public function desactivarDisponibilidad(Request $request, AgendaConsejeriaService $agenda, int $bloque): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $docente = DB::table('core.docente')->where('id_persona', $persona)->where('estado', 'Activo')->firstOrFail(['id_docente']);
        $agenda->desactivarBloque((int) $docente->id_docente, $bloque);

        return back()->with('status', 'Franja de consejería retirada.');
    }

    public function solicitar(Request $request, ConsejeriaService $consejeria): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $estudiante = DB::table('core.estudiante')->where('id_persona', $persona)->where('estado', 'Activo')->firstOrFail(['id_estudiante', 'id_escuela']);
        $datos = $request->validate([
            'id_periodo' => ['required', 'integer', 'exists:App\Shared\Models\Core\PeriodoAcademico,id_periodo'],
            'id_seccion' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $consejeria->solicitar((int) $estudiante->id_estudiante, (int) $estudiante->id_escuela, (int) $datos['id_periodo'], (int) $datos['id_seccion'], $datos['motivo']);

        return back()->with('status', 'Solicitud de consejería registrada.');
    }

    public function reservar(Request $request, ConsejeriaService $consejeria, int $solicitud): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $datos = $request->validate(['fecha_hora' => ['required', 'date']]);
        $consejeria->reservarTurno($persona, $request->user()->getKey(), $solicitud, $datos['fecha_hora']);

        return back()->with('status', 'Turno de consejería reservado.');
    }

    public function programarGrupal(Request $request, ConsejeriaService $consejeria): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $datos = $request->validate([
            'id_escuela' => ['required', 'integer', 'min:1'],
            'id_periodo' => ['required', 'integer', 'min:1'],
            'id_seccion' => ['required', 'integer', 'min:1'],
            'tema' => ['required', 'string', 'min:5', 'max:255'],
            'fecha_hora' => ['required', 'date'],
            'duracion_minutos' => ['required', 'integer', 'in:15,30,45,60'],
            'participantes' => ['required', 'array', 'min:1'],
            'participantes.*' => ['integer', 'min:1'],
        ]);

        $consejeria->programarGrupal(
            $persona,
            (int) $datos['id_escuela'],
            (int) $datos['id_periodo'],
            (int) $datos['id_seccion'],
            $datos['participantes'],
            $datos,
        );

        return back()->with('status', 'Sesión de consejería grupal programada.');
    }

    public function resultado(Request $request, ConsejeriaService $consejeria, int $atencion): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $datos = $request->validate([
            'resultado' => ['required', 'in:ATENDIDA,INASISTENCIA,NO_REALIZADA,NUEVA_CONSEJERIA,REMITIR_TUTORIA'],
            'actividad' => ['nullable', 'string', 'max:500'],
            'acuerdos' => ['nullable', 'string', 'max:1000'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $consejeria->registrarResultado($request->user(), $persona, $atencion, $datos);

        return back()->with('status', 'Resultado F5 de consejería registrado.');
    }

    public function cancelar(Request $request, ConsejeriaService $consejeria, int $solicitud): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $datos = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);
        $consejeria->cancelarTurno($persona, $request->user()->getKey(), $solicitud, $datos['motivo']);

        return back()->with('status', 'Atención de consejería cancelada y turno liberado.');
    }

    public function cancelarGrupal(Request $request, ConsejeriaService $consejeria, int $grupal): RedirectResponse
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $datos = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);
        $consejeria->cancelarGrupal($persona, $grupal, $datos['motivo']);

        return back()->with('status', 'Sesión de consejería grupal cancelada.');
    }
}
