<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Requests\CambioCitaTutoriaRequest;
use App\Modules\SeguimientoEstudiante\Requests\ResolverCitaTutoriaRequest;
use App\Modules\SeguimientoEstudiante\Requests\SolicitudTutoriaRequest;
use App\Modules\SeguimientoEstudiante\Responses\DescargaPdf;
use App\Modules\SeguimientoEstudiante\Services\EvidenciaExpedienteService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\IngresoNivelacionService;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\CambioTutorService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\DerivacionBienestarService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\SeguimientoIndividualService;
use App\Shared\Models\Core\Estudiante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class SeguimientoEstudianteController extends Controller
{
    public function __construct(
        private readonly SeguimientoEstudianteService $service,
        private readonly ExpedientePolicy $policy,
        private readonly SolicitudTutoriaService $solicitudes,
    ) {}

    public function expediente(Request $request, EvidenciaExpedienteService $evidencia, string $estudiante): View
    {
        $persona = $this->service->personaVinculada($request->user());
        $id = filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $perfil = $this->policy->visibles($request->user(), $persona)
            ->with('persona:id_persona,nombres,apellido_paterno,apellido_materno')
            ->findOrFail($id, ['id_estudiante', 'id_persona', 'codigo_universitario', 'estado']);

        $puedeSolicitar = $this->policy->puedeSolicitar($request->user(), $persona, $perfil);
        $periodos = $puedeSolicitar
            ? $this->solicitudes->periodosActivos()->orderBy('fecha_inicio')->get(['id_periodo', 'codigo'])
            : collect();
        $solicitudes = $this->solicitudes->visibles($request->user(), $persona, $perfil)
            ->orderByDesc('solicitud.solicitada_en')
            ->orderByDesc('solicitud.id_solicitud')
            ->paginate(15)->withQueryString();
        $historicas = $this->solicitudes->historicas($persona, $perfil);
        $esTutorVigente = $this->policy->asignacionesVigentes($persona)
            ->where('asignacion.id_estudiante', $id)
            ->exists();
        $puedeProgramar = $esTutorVigente
            && (int) $perfil->id_persona !== $persona
            && $perfil->estado === 'Activo'
            && $request->user()->can('seguimiento-estudiante.tutoria.programar');
        $claveEnvio = (string) Str::uuid();

        $resumenPropio = (int) $perfil->id_persona === $persona ? $evidencia->resumenPropio($perfil) : null;
        $registros = $evidencia->consultar($request->user(), $persona, $perfil);
        $seguimientos = (int) $perfil->id_persona !== $persona && $request->user()->can('seguimiento-estudiante.tutoria.view')
            ? DB::table(SeguimientoIndividualService::TABLA)->where('id_estudiante', $id)->orderByDesc('id')->get()
            : collect();
        $derivaciones = (int) $perfil->id_persona !== $persona && $request->user()->can('seguimiento-estudiante.tutoria.view')
            ? DB::table(DerivacionBienestarService::TABLA)->where('id_estudiante', $id)->orderByDesc('id')->get()
            : collect();

        return view('modules.seguimiento-estudiante.expediente', $registros + compact(
            'resumenPropio', 'perfil', 'puedeSolicitar', 'periodos', 'solicitudes', 'historicas',
            'claveEnvio', 'puedeProgramar', 'persona', 'seguimientos', 'derivaciones',
        ));
    }

    public function solicitarTutoria(SolicitudTutoriaRequest $request, string $estudiante): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $id = filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $this->solicitudes->registrar($request->user(), $persona, $id, $request->validated());

        return redirect()->route('seguimiento-estudiante.expediente', $id)
            ->with('status', 'Solicitud de tutoría registrada.');
    }

    public function programarTutoria(ResolverCitaTutoriaRequest $request, string $estudiante, string $solicitud, string $accion = 'programar'): RedirectResponse
    {
        $persona = $request->persona();
        $id = filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $idSolicitud = filter_var($solicitud, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false || $idSolicitud === false, 404);

        $datos = $request->validated();

        $this->solicitudes->resolverCita($request->user(), $persona, $id, $idSolicitud, $accion, $datos);

        $mensaje = match ($accion) {
            'programar' => 'Cita de tutoría programada.',
            'reprogramar' => 'Cita de tutoría reprogramada.',
            'mantener' => 'Se mantuvo la solicitud de tutoría.',
            'cancelar' => 'Solicitud de tutoría cancelada.',
            'registrar' => 'Atención de tutoría registrada.',
            'corregir' => 'Atención de tutoría corregida.',
            'cumplir' => 'Compromiso registrado como cumplido.',
        };

        return redirect()->route('seguimiento-estudiante.expediente', $id)->with('status', $mensaje);
    }

    public function solicitarCambioTutoria(CambioCitaTutoriaRequest $request, string $estudiante, string $solicitud): RedirectResponse
    {
        $persona = $request->persona();
        $id = filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $idSolicitud = filter_var($solicitud, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false || $idSolicitud === false, 404);

        $datos = $request->validated();
        $this->solicitudes->solicitarCambio($request->user(), $persona, $id, $idSolicitud, $datos);

        return redirect()->route('seguimiento-estudiante.expediente', $id)
            ->with('status', 'Petición de cambio enviada al tutor.');
    }

    public function solicitarCambioTutor(Request $request, CambioTutorService $cambios, string $estudiante): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $id = filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);
        $datos = $request->validate([
            'id_periodo' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $cambios->solicitar($request->user(), $persona, $id, (int) $datos['id_periodo'], $datos['motivo']);

        return redirect()->route('seguimiento-estudiante.expediente', $id)
            ->with('status', 'Solicitud de cambio de tutor enviada a Coordinación.');
    }

    public function abrirSeguimiento(Request $request, SeguimientoIndividualService $seg, string $estudiante): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);
        $datos = $request->validate([
            'id_periodo' => ['required', 'integer', 'min:1'],
            'objetivo' => ['required', 'string', 'min:5', 'max:1000'],
            'proxima_revision' => ['nullable', 'date'],
            'id_atencion' => ['nullable', 'integer', 'min:1'],
        ]);

        $seg->abrir(
            $request->user(),
            $persona,
            (int) $perfil->id_estudiante,
            (int) $datos['id_periodo'],
            $datos['objetivo'],
            $datos['proxima_revision'] ?? null,
            isset($datos['id_atencion']) ? (int) $datos['id_atencion'] : null,
        );

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)->with('status', 'Seguimiento individual abierto.');
    }

    public function registrarRevisionSeguimiento(Request $request, SeguimientoIndividualService $seg, string $estudiante, int $seguimiento): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);
        $datos = $request->validate([
            'objetivo' => ['required', 'string', 'min:5', 'max:1000'],
            'observacion' => ['required', 'string', 'min:5', 'max:1000'],
            'proxima_revision' => ['nullable', 'date'],
        ]);

        $seg->agregarRevision(
            $request->user(),
            $persona,
            (int) $perfil->id_estudiante,
            $seguimiento,
            $datos['objetivo'],
            $datos['observacion'],
            $datos['proxima_revision'] ?? null,
        );

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)->with('status', 'Revisión registrada.');
    }

    public function cerrarSeguimiento(Request $request, SeguimientoIndividualService $seg, string $estudiante, int $seguimiento): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);
        $datos = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:1000']]);

        $seg->cerrar($request->user(), $persona, (int) $perfil->id_estudiante, $seguimiento, $datos['motivo']);

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)->with('status', 'Seguimiento individual cerrado.');
    }

    public function derivarBienestar(Request $request, DerivacionBienestarService $derivaciones, string $estudiante): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);
        $datos = $request->validate([
            'id_atencion' => ['required', 'integer', 'min:1'],
            'clave_envio' => ['required', 'string', 'max:80'],
            'area_destino' => ['required', 'string', 'max:120'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
            'resumen_academico' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $derivaciones->remitir(
            $request->user(),
            $persona,
            (int) $perfil->id_estudiante,
            (int) $datos['id_atencion'],
            $datos['clave_envio'],
            $datos['area_destino'],
            $datos['motivo'],
            $datos['resumen_academico'],
        );

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)->with('status', 'Derivación F6-A procesada.');
    }

    public function registrarContrarreferencia(Request $request, DerivacionBienestarService $derivaciones, string $estudiante, int $derivacion): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);
        $datos = $request->validate([
            'fecha_contrarreferencia' => ['required', 'date'],
            'recomendaciones' => ['required', 'string', 'min:5', 'max:1500'],
        ]);

        $derivaciones->registrarContrarreferencia(
            $request->user(),
            $persona,
            (int) $perfil->id_estudiante,
            $derivacion,
            $datos['fecha_contrarreferencia'],
            $datos['recomendaciones'],
        );

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)->with('status', 'Contrarreferencia F6-B registrada.');
    }

    public function sincronizarDerivacionBienestar(Request $request, DerivacionBienestarService $derivaciones, string $estudiante, int $derivacion): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);

        $sincronizada = $derivaciones->sincronizarDesdeBienestar(
            $request->user(),
            $persona,
            (int) $perfil->id_estudiante,
            $derivacion,
        );

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)
            ->with('status', $sincronizada ? 'Contrarreferencia F6-B sincronizada desde Bienestar.' : 'Bienestar aún no registra el cierre del caso.');
    }

    public function cerrarDerivacion(Request $request, DerivacionBienestarService $derivaciones, string $estudiante, int $derivacion): RedirectResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $perfil = $this->expedienteTercero($request->user(), $persona, $estudiante);
        $datos = $request->validate(['motivo_cierre' => ['required', 'string', 'min:5', 'max:1000']]);

        $derivaciones->cerrarSinRespuesta($request->user(), $persona, (int) $perfil->id_estudiante, $derivacion, $datos['motivo_cierre']);

        return redirect()->route('seguimiento-estudiante.expediente', $perfil->id_estudiante)->with('status', 'Derivación cerrada sin respuesta.');
    }

    private function expedienteTercero(User $user, int $persona, string $estudiante): Estudiante
    {
        $id = filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $perfil = $this->policy->visibles($user, $persona)->findOrFail($id, ['id_estudiante', 'id_persona']);
        abort_if((int) $perfil->id_persona === $persona, 403);

        return $perfil;
    }

    public function constanciaTutoria(Request $request, DescargaPdf $pdf, string $solicitud): Response
    {
        $persona = $this->service->personaVinculada($request->user());
        $id = filter_var($solicitud, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);
        $datos = $this->solicitudes->constancia($request->user(), $persona, $id);
        abort_if($datos === null, 404);

        return $pdf->generar('modules.seguimiento-estudiante.tutoria.constancia-pdf', $datos, 'constancia-tutoria.pdf');
    }

    public function ingresoNivelacion(Request $request, IngresoNivelacionService $nivelacion, ?string $estudiante = null): View
    {
        $persona = $this->service->personaVinculada($request->user());
        $id = $estudiante === null ? null : filter_var($estudiante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return view('modules.seguimiento-estudiante.nivelacion.ingreso', $nivelacion->consultar($persona, $id));
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $persona = $this->service->personaVinculada($request->user());
        $visibles = $this->policy->visibles($request->user(), $persona);
        $solicitudesPendientes = DB::table('seguimiento_estudiante.solicitud_estudiante as solicitud')
            ->join('core.estudiante', 'core.estudiante.id_estudiante', '=', 'solicitud.id_estudiante')
            ->whereIn('solicitud.estado', ['Pendiente', 'Programada'])
            ->where(function ($consulta) use ($request, $persona) {
                $consulta->where('core.estudiante.id_persona', $persona);
                if ($request->user()->can('seguimiento-estudiante.directorio.coordinacion')) {
                    $consulta->orWhereExists($this->policy->coordinacion($request->user(), $persona)
                        ->whereColumn('ambito.id_periodo', 'solicitud.id_periodo'));
                }
                if ($request->user()->can('seguimiento-estudiante.tutoria.view')) {
                    $consulta->orWhereExists($this->policy->asignacionesVigentes($persona)
                        ->whereColumn('asignacion.id_estudiante', 'solicitud.id_estudiante')
                        ->whereColumn('asignacion.id_periodo', 'solicitud.id_periodo'));
                }
            })->count();

        $avisosSinLeer = DB::table('seguimiento_estudiante.tutoria_aviso')
            ->where('id_usuario', $request->user()->getKey())
            ->where('id_persona', $persona)
            ->whereNull('leido_en')
            ->count();

        $periodosActivos = $this->solicitudes->periodosActivos()
            ->orderBy('fecha_inicio')
            ->get(['id_periodo', 'codigo']);

        return response()->json([
            'module' => 'Seguimiento al Estudiante',
            'schema' => 'seguimiento_estudiante',
            'persona_id' => $persona,
            'periodos_activos' => $periodosActivos,
            'expedientes_visibles' => $visibles->count(),
            'solicitudes_pendientes' => $solicitudesPendientes,
            'avisos_sin_leer' => $avisosSinLeer,
        ])->header('Cache-Control', 'private, no-store');
    }
}
