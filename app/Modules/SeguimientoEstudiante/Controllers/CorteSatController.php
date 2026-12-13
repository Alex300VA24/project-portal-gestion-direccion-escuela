<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\Sat\TrayectoriaService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CorteSatController extends Controller
{
    public function __construct(
        private readonly SeguimientoEstudianteService $identidad,
        private readonly AsignacionTutoriaService $asignaciones,
    ) {}

    private function ambito(Request $request, int $escuela, int $periodo, bool $bloquear = false): object
    {
        $persona = $this->identidad->personaVinculada($request->user());
        $consulta = $this->asignaciones->ambitos($persona)
            ->where('ambito.id_escuela', $escuela)
            ->where('ambito.id_periodo', $periodo);

        return $consulta->when($bloquear, fn ($q) => $q->sharedLock())
            ->firstOrFail(['escuela.nombre as escuela', 'periodo.codigo as periodo', 'periodo.fecha_inicio', 'periodo.fecha_fin']);
    }

    public function mostrar(Request $request, int $escuela, int $periodo, ColaRecepcion $cola): View
    {
        $ambito = $this->ambito($request, $escuela, $periodo);
        $criterios = DB::table(CorteSat::CRITERIOS)
            ->where('id_escuela', $escuela)->where('id_periodo', $periodo)->orderByDesc('revision');
        $vigente = $criterios->first();
        $historial = $criterios->paginate(10, ['*'], 'criterios')->withQueryString();
        $alertas = DB::table(CorteSat::ALERTAS.' as a')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'a.id_estudiante')
            ->join(CorteSat::PARAMETROS.' as p', 'p.id_parametro', '=', 'a.id_parametro')
            ->leftJoin(CorteSat::EVALUACIONES.' as v', 'v.id', '=', 'a.id_evaluacion')
            ->where('a.id_periodo', $periodo)
            ->where(fn ($q) => $q->where('a.id_escuela', $escuela)->orWhere('e.id_escuela', $escuela))
            ->whereNotNull('a.senal')
            ->orderByDesc('a.id_alerta')
            ->paginate(25, [
                'a.id_alerta', 'a.id_estudiante', 'a.id_seccion', 'a.senal', 'a.valor_detectado',
                'a.estado', 'a.requiere_revision', 'a.motivo', 'a.resuelto_por', 'a.cerrada_en',
                'a.id_evaluacion', 'e.codigo_universitario', 'p.codigo as parametro', 'v.nivel',
            ], 'alertas')
            ->withQueryString();

        $estudiantes = DB::table('core.estudiante as e')
            ->join('core.persona as per', 'per.id_persona', '=', 'e.id_persona')
            ->leftJoin(TrayectoriaService::TABLA.' as t', fn ($j) => $j
                ->on('t.id_estudiante', '=', 'e.id_estudiante')->where('t.id_periodo', $periodo))
            ->leftJoin(ContinuidadService::REGISTROS.' as c', fn ($j) => $j
                ->on('c.id_estudiante', '=', 'e.id_estudiante')->where('c.id_periodo', $periodo))
            ->leftJoin(ExpedienteLongitudinalService::TABLA.' as exp', 'exp.id_estudiante', '=', 'e.id_estudiante')
            ->where('e.id_escuela', $escuela)
            ->where('e.estado', 'Activo')
            ->orderBy('e.codigo_universitario')
            ->paginate(20, [
                'e.id_estudiante', 'e.codigo_universitario', 'per.nombres', 'per.apellido_paterno', 'per.apellido_materno',
                't.clasificacion as trayectoria', 'c.estado as continuidad', 'c.observado_en', 'c.fuente_completa', 'c.sin_causa_oficial',
                'exp.ciclo as ciclo_longitudinal', 'exp.version as revision_longitudinal',
            ], 'estudiantes')
            ->withQueryString();

        $ultimaTandaCont = DB::table('seguimiento_estudiante.recepcion_lote as l')
            ->join('seguimiento_estudiante.recepcion_revision as r', 'r.id_lote', '=', 'l.id_lote')
            ->where(['l.id_escuela' => $escuela, 'l.id_periodo' => $periodo, 'l.tipo' => 'continuidad'])
            ->orderByDesc('r.revisado_en')
            ->orderByDesc('r.version')
            ->first(['l.id_lote', 'r.version', 'r.fecha_corte', 'r.resultado']);

        $tandaContinuidad = null;
        if ($ultimaTandaCont !== null) {
            $estadoCola = $cola->estado((int) $ultimaTandaCont->id_lote, (int) $ultimaTandaCont->version);
            $resultadoTanda = json_decode((string) $ultimaTandaCont->resultado, true, 512, JSON_THROW_ON_ERROR);
            $padronTanda = $resultadoTanda['padron'] ?? [];
            $tandaContinuidad = [
                'corte' => $ultimaTandaCont->fecha_corte,
                'estado' => $estadoCola['estado'] ?? 'Pendiente',
                'pendientes' => $estadoCola['pendientes'] ?? 0,
                'procesados' => $estadoCola['procesados'] ?? 0,
                'errores' => $estadoCola['errores'] ?? 0,
                'cobertura' => $padronTanda['cobertura'] ?? [],
                'fuente_completa' => $padronTanda['fuente_completa'] ?? false,
                'motivo_incompleto' => $padronTanda['motivo_incompleto'] ?? null,
            ];
        }

        return view('modules.seguimiento-estudiante.sat', compact(
            'ambito', 'escuela', 'periodo', 'vigente', 'historial', 'alertas', 'estudiantes', 'tandaContinuidad',
        ));
    }

    public function aprobar(Request $request, int $escuela, int $periodo, CorteSat $sat): RedirectResponse
    {
        DB::transaction(function () use ($request, $escuela, $periodo, $sat) {
            $ambito = $this->ambito($request, $escuela, $periodo, true);
            $hasta = min($ambito->fecha_fin, now('America/Lima')->toDateString());
            $datos = $request->validate([
                'revision' => 'required|integer|min:0',
                'fuente' => 'required|string|max:500',
                'corte' => "required|date_format:Y-m-d|after_or_equal:$ambito->fecha_inicio|before_or_equal:$hasta",
                'critica' => 'required|numeric|between:0,20|lte:preventiva',
                'preventiva' => 'required|numeric|between:0,20',
                'min_parciales' => 'required|integer|min:1',
                'vigencia' => 'required|integer|between:0,366',
                'ausencia' => 'required|numeric|gt:0|max:100',
                'repeticion_preventiva' => 'required|integer|min:2',
                'repeticion_alta' => 'required|integer|gte:repeticion_preventiva',
                'repeticion_critica' => 'required|integer|gte:repeticion_alta',
            ]);
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["ses-sat-$escuela-$periodo"]);
            $ultimo = DB::table(CorteSat::CRITERIOS)
                ->where('id_escuela', $escuela)->where('id_periodo', $periodo)->orderByDesc('revision')->first();
            if ((int) $datos['revision'] !== (int) ($ultimo->revision ?? 0) || ($ultimo && $datos['corte'] < $ultimo->corte)) {
                throw ValidationException::withMessages(['revision' => 'Actualiza la revisión y verifica la fecha del corte vigente.']);
            }
            $reglas = collect($datos)->except(['revision', 'fuente', 'corte'])->all();
            DB::table(CorteSat::CRITERIOS)->insert([
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'revision' => (int) $datos['revision'] + 1,
                'fuente' => $datos['fuente'],
                'corte' => $datos['corte'],
                'aprobado_por' => $request->user()->getKey(),
                'reglas' => json_encode($reglas, JSON_THROW_ON_ERROR),
            ]);
            $sat->procesar($escuela, $periodo);
        });

        return back()->with('status', 'Corte aprobado y evaluado.');
    }

    public function resolver(Request $request, int $escuela, int $periodo, int $alerta): RedirectResponse
    {
        DB::transaction(function () use ($request, $escuela, $periodo, $alerta) {
            $this->ambito($request, $escuela, $periodo, true);
            $datos = $request->validate([
                'estado' => 'required|in:Atendida,Descartada',
                'motivo' => 'required|string|min:5|max:1000',
                'evaluacion' => 'required|integer',
            ]);
            $consulta = DB::table(CorteSat::ALERTAS)
                ->where('id_alerta', $alerta)
                ->where('id_escuela', $escuela)
                ->where('id_periodo', $periodo)
                ->whereNotNull('senal');
            $fila = (clone $consulta)->lockForUpdate()->firstOrFail();
            if ($fila->estado !== 'Abierta' || (int) $fila->id_evaluacion !== (int) $datos['evaluacion']) {
                throw ValidationException::withMessages(['estado' => 'La alerta cambió. Revisa la última evaluación.']);
            }
            $consulta->update([
                'estado' => $datos['estado'],
                'motivo' => $datos['motivo'],
                'requiere_revision' => false,
                'resuelto_por' => $request->user()->getKey(),
                'cerrada_en' => now()->max(CarbonImmutable::parse($fila->generada_en)),
            ]);
        });

        return back()->with('status', 'Decisión registrada.');
    }

    public function evaluarContinuidad(Request $request, int $escuela, int $periodo, ContinuidadService $continuidad): RedirectResponse
    {
        $this->ambito($request, $escuela, $periodo);
        $datos = $request->validate([
            'id_estudiante' => ['required', 'integer', 'min:1'],
            'fuente_completa' => ['required', 'boolean'],
            'sin_causa_oficial' => ['required', 'boolean'],
            'causa_oficial' => ['nullable', 'string', 'max:255'],
            'observado_en' => ['required', 'date'],
            'fuente' => ['required', 'string', 'max:255'],
            'motivo_rectificacion' => ['nullable', 'string', 'min:5', 'max:1000'],
            'referencia_documento' => ['nullable', 'string', 'min:3', 'max:250'],
        ]);

        DB::table('core.estudiante')
            ->where('id_estudiante', (int) $datos['id_estudiante'])
            ->where('id_escuela', $escuela)
            ->firstOrFail(['id_estudiante']);

        $previo = DB::table(ContinuidadService::REGISTROS)
            ->where(['id_estudiante' => (int) $datos['id_estudiante'], 'id_periodo' => $periodo])
            ->first(['revision_fuente']);

        if ($previo !== null && (empty($datos['motivo_rectificacion']) || empty($datos['referencia_documento']))) {
            throw ValidationException::withMessages([
                'motivo_rectificacion' => 'Toda rectificación manual requiere motivo y referencia documental.',
            ]);
        }

        $continuidad->registrar(
            escuela: $escuela,
            periodo: $periodo,
            estudiante: (int) $datos['id_estudiante'],
            fuenteCompleta: (bool) $datos['fuente_completa'],
            sinCausaOficial: (bool) $datos['sin_causa_oficial'],
            causaOficial: $datos['causa_oficial'] ?? null,
            observadoEn: $datos['observado_en'],
            fuente: $datos['fuente'],
            actor: $request->user(),
            meta: [
                'modo_registro' => 'MANUAL',
                'motivo_rectificacion' => $datos['motivo_rectificacion'] ?? null,
                'referencia_documento' => $datos['referencia_documento'] ?? null,
                'revision_fuente' => $previo?->revision_fuente,
            ],
        );

        return back()->with('status', 'Continuidad evaluada y registrada.');
    }

    public function ejecutarContinuidadAutomatica(Request $request, int $escuela, int $periodo, ContinuidadService $continuidad): RedirectResponse
    {
        $ambito = $this->ambito($request, $escuela, $periodo);
        $hasta = min($ambito->fecha_fin, now('America/Lima')->toDateString());
        $datos = $request->validate([
            'corte' => "required|date_format:Y-m-d|after_or_equal:{$ambito->fecha_inicio}|before_or_equal:{$hasta}",
        ]);

        $res = $continuidad->despacharTanda($escuela, $periodo, (string) $datos['corte'], $request->user());

        return back()->with('status', "Detección automática de continuidad encolada para {$res['estudiantes']} estudiante(s).");
    }

    public function gestionarExpediente(Request $request, int $escuela, int $periodo, int $estudiante, ExpedienteLongitudinalService $longitudinal): RedirectResponse
    {
        $this->ambito($request, $escuela, $periodo);
        DB::table('core.estudiante')
            ->where('id_estudiante', $estudiante)
            ->where('id_escuela', $escuela)
            ->firstOrFail(['id_estudiante']);

        $datos = $request->validate([
            'accion' => ['required', 'in:cerrar,rectificar'],
            'revision' => ['required', 'integer', 'min:0'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
            'respaldo' => [
                $request->input('accion') === 'rectificar' ? 'required' : 'nullable',
                'string', 'min:3', 'max:255',
            ],
        ]);

        if ($datos['accion'] === 'cerrar') {
            $longitudinal->cerrar($request->user(), $estudiante, (int) $datos['revision'], $datos['motivo'], $datos['respaldo'] ?? null);
        } else {
            $longitudinal->rectificar($request->user(), $estudiante, (int) $datos['revision'], $datos['motivo'], (string) $datos['respaldo']);
        }

        return back()->with('status', $datos['accion'] === 'cerrar' ? 'Expediente longitudinal cerrado.' : 'Expediente longitudinal rectificado y reabierto.');
    }
}
