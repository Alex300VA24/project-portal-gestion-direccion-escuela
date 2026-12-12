<?php

namespace App\Modules\GestionHorarios\Controllers;

use App\Models\User;
use App\Modules\GestionHorarios\Repositories\HorariosPublicadosRepository;
use App\Modules\GestionHorarios\Requests\HorarioRequest;
use App\Modules\GestionHorarios\Services\ConsultaPublicadaPresentacion;
use App\Modules\GestionHorarios\Services\DescargaConsultaPublicada;
use App\Shared\Controllers\ModuleController;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class HorarioController extends ModuleController
{
    protected const MODULE = 'Gestión de Horarios';

    protected const SCHEMA = 'gestion_horarios';

    protected const VIEW = 'modules.gestion-horarios.index';

    public function index(): View
    {
        /** @var User|null $usuario */
        $usuario = Auth::user();
        $puedeAdministrar = $usuario
            && $usuario->hasAnyRole(['director_escuela', 'secretaria']);
        $revisionesDisponibles = false;

        if ($puedeAdministrar) {
            try {
                $revisionesDisponibles = DB::connection()
                    ->getSchemaBuilder()
                    ->hasTable('gestion_horarios.revision_oferta_pendiente');
            } catch (QueryException $e) {
                report($e);
            }
        }

        return parent::index()->with([
            'puedeAdministrar' => $puedeAdministrar,
            'revisionesDisponibles' => $revisionesDisponibles,
        ]);
    }

    public function publicados(Request $request): JsonResponse|RedirectResponse
    {
        // Conservar el contrato JSON para clientes que lo solicitan explícitamente.
        if (! $request->wantsJson()) {
            return redirect()->route('gestion-horarios.consulta-publicados', $request->only(['periodo', 'modalidad', 'valor', 'seccion']));
        }

        return response()->json(['data' => $this->consultaPublicados()->get()]);
    }

    public function catalogoPublico(): View|Response
    {
        try {
            $horarios = $this->consultaPublicados()->reorder('publicado_en', 'desc')->orderByDesc('id_horario')->paginate(20);

            return view('modules.gestion-horarios.catalogo-publico', compact('horarios'));
        } catch (QueryException $e) {
            report($e);

            return response()->view('modules.gestion-horarios.catalogo-publico', ['horarios' => null], 503);
        }
    }

    public function consultarPublicados(Request $request, bool $historico = false): View|Response|RedirectResponse
    {
        try {
            if (! $historico && ($request->user()?->hasRole('alumno', 'web') || (DB::getSchemaBuilder()->hasTable('gestion_horarios.propuesta_sedes') && DB::table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('h.estado', 'PUBLICADO')->exists()))) {
                return redirect()->route('gestion-horarios.consulta-publicados', $request->only(['periodo', 'sede', 'ciclo', 'seccion', 'docente', 'ambiente']));
            }
        } catch (QueryException $error) {
            report($error);

            return response()->view('modules.gestion-horarios.publicados-error', [], 503);
        }
        if (ConsultaPublicacionDemoController::habilitada($request)) {
            return (new ConsultaPublicacionDemoController)->consulta($request);
        }
        if ($request->filled('valor')) {
            return $this->semanaPublicada($request);
        }
        $filtros = $request->validate(['periodo' => ['nullable', 'integer', 'min:1'], 'modalidad' => ['nullable', 'in:ciclo,docente,ambiente'], 'descargar' => ['nullable', 'in:pdf,xlsx']]);
        abort_if(isset($filtros['descargar']), 422, 'Seleccione un horario publicado.');
        try {
            $repo = new HorariosPublicadosRepository(DB::connection());
            $periodos = $repo->periodos();
            $periodo = isset($filtros['periodo']) ? (int) $filtros['periodo'] : ($periodos->isNotEmpty() ? (int) $periodos->first()->id_periodo : null);
            $catalogos = $periodo && $periodos->contains(fn ($p) => (int) $p->id_periodo === $periodo)
                ? $repo->catalogos($periodo) : ['ciclos' => collect(), 'secciones' => collect(), 'ambientes' => collect(), 'docentes' => collect()];
            $consulta = $this->consultaPublicados();
            if ($periodo) {
                $consulta->where('id_periodo', $periodo);
            }

            return view('modules.gestion-horarios.publicados-pagina', [
                'horarios' => $consulta->paginate(20)->withQueryString(),
                'periodo' => $periodo ?? '',
                'periodos' => $periodos,
                'catalogos' => $catalogos,
            ]);
        } catch (QueryException $e) {
            report($e);

            return response()->view('modules.gestion-horarios.publicados-error', [], 503);
        }
    }

    public function semanaPublicada(Request $request): View|Response|RedirectResponse
    {
        if (ConsultaPublicacionDemoController::habilitada($request)) {
            return (new ConsultaPublicacionDemoController)->consulta($request);
        }
        $filtros = $request->validate([
            'periodo' => ['required', 'integer', 'min:1'],
            'modalidad' => ['required', 'in:ciclo,ambiente,docente'],
            'valor' => ['required', 'integer', 'min:1'],
            'seccion' => ['nullable', 'string', 'max:30', 'regex:/^[\pL\pN -]+$/u'],
            'descargar' => ['nullable', 'in:pdf,xlsx'],
        ]);
        try {
            $repo = new HorariosPublicadosRepository(DB::connection());
            $periodo = $repo->periodos()->first(fn ($p) => (int) $p->id_periodo === (int) $filtros['periodo']);
            if (! $periodo) {
                throw ValidationException::withMessages(['periodo' => 'Seleccione un periodo con horarios publicados.']);
            }
            $catalogos = $repo->catalogos((int) $filtros['periodo']);
            $valor = (int) $filtros['valor'];
            $permitido = match ($filtros['modalidad']) {
                'ciclo' => $catalogos['ciclos']->contains(fn ($v) => (int) $v === $valor),
                'ambiente' => $catalogos['ambientes']->contains('id', $valor),
                'docente' => $catalogos['docentes']->contains('id', $valor),
            };
            if (! $permitido) {
                throw ValidationException::withMessages(['valor' => 'La opción seleccionada no corresponde al periodo.']);
            }
            if (! empty($filtros['seccion']) && ($filtros['modalidad'] !== 'ciclo' || ! $catalogos['secciones']->contains(fn ($s) => $s['ciclo'] === $valor && $s['codigo'] === $filtros['seccion']))) {
                throw ValidationException::withMessages(['seccion' => 'La sección no corresponde al ciclo y periodo seleccionados.']);
            }
            $sesiones = $repo->sesiones(
                (int) $filtros['periodo'], $filtros['modalidad'], (int) $filtros['valor'], $filtros['seccion'] ?? null
            );
            $descripcion = match ($filtros['modalidad']) {
                'ciclo' => 'Ciclo '.$valor,
                'ambiente' => ($catalogos['ambientes']->firstWhere('id', $valor)['codigo'] ?? '').' · '.($catalogos['ambientes']->firstWhere('id', $valor)['nombre'] ?? ''),
                'docente' => $catalogos['docentes']->firstWhere('id', $valor)['nombre'] ?? '',
            };

            $consulta = $this->consultaPublicados()->where('id_periodo', $periodo->id_periodo);
            $planos = ConsultaPublicadaPresentacion::cuadriculas($sesiones->all(), $filtros['modalidad'], $descripcion);
            if (($filtros['descargar'] ?? null) === 'xlsx') {
                abort_if($sesiones->isEmpty(), 422, 'No hay sesiones para los filtros seleccionados.');
                $docentes = $sesiones->groupBy('id_actividad');
                $bytes = (new \App\Modules\GestionHorarios\Services\ExportacionHorarios(DB::connection()))->xlsx([
                    'sesiones' => $sesiones, 'docentes' => $docentes,
                    'periodoSeleccionado' => $periodo, 'seleccion' => (object) ['estado' => 'PUBLICADO'],
                    'bloquesPeriodo' => collect(), 'alcanceExportacion' => $filtros['modalidad'] === 'ciclo' ? '' : $descripcion,
                ]);
                return response($bytes)->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->header('Content-Disposition', 'attachment; filename="horario-publicado-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $periodo->codigo).'.xlsx"')->header('Cache-Control', 'private, no-store');
            }
            if (($filtros['descargar'] ?? null) === 'pdf') {
                return DescargaConsultaPublicada::pdf($planos, $periodo);
            }

            return view('modules.gestion-horarios.publicados-pagina', [
                'filtrosConsulta' => $filtros,
                'horarios' => $consulta->paginate(20)->withQueryString(), 'periodo' => $periodo->id_periodo,
                'periodos' => $repo->periodos(), 'catalogos' => $catalogos,
                'planos' => $planos, 'descripcion' => $descripcion,
            ]);
        } catch (QueryException $e) {
            report($e);

            return response()->view('modules.gestion-horarios.publicados-error', [], 503);
        }
    }

    public function panel(Request $request): View|Response|RedirectResponse
    {
        if (ConsultaPublicacionDemoController::habilitada($request)) {
            return (new ConsultaPublicacionDemoController)->panel($request);
        }
        $f = $request->validate(['periodo' => ['nullable', 'integer', 'min:1'], 'fragmento' => ['nullable', 'in:1'], 'sede' => ['nullable', 'in:TRUJILLO,VALLE_JEQUETEPEQUE,SIN_SEDE']]);
        try {
            $repo = new HorariosPublicadosRepository(DB::connection());
            $ahora = Carbon::now('America/Lima');
            $periodos = $repo->periodosConVigencia();
            $vigente = fn ($p) => ConsultaPublicadaPresentacion::vigente($p, $ahora->format('Y-m-d'));
            $periodo = isset($f['periodo']) ? $periodos->firstWhere('id_periodo', (int) $f['periodo']) : ($periodos->first($vigente) ?? $periodos->first());
            if (isset($f['periodo']) && ! $periodo) {
                throw ValidationException::withMessages(['periodo' => 'Seleccione un periodo publicado.']);
            }
            $enVigencia = $periodo && $vigente($periodo);
            $dia = ['DOMINGO', 'LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES', 'SABADO'][$ahora->dayOfWeek];
            $ambientes = $periodo ? $repo->catalogos((int) $periodo->id_periodo)['ambientes']->all() : [];
            $sesiones = $enVigencia ? $repo->sesionesDeAmbientes((int) $periodo->id_periodo, $dia)->all() : [];
            // Las sedes de publicaciones conjuntas proceden de su instantánea, no de nombres.
            $sedes = [];
            if ($periodo && DB::getSchemaBuilder()->hasTable('gestion_horarios.propuesta_sedes')) {
                $publicadas = (new \App\Modules\GestionHorarios\Services\PresentacionPropuesta(DB::connection()))->publicadas((int) $periodo->id_periodo);
                foreach ($publicadas as $fila) {
                    $sedes[$fila->id_ambiente] = $fila->sede;
                }
            }
            $ambientes = array_map(fn ($a) => $a + ['sede' => $sedes[$a['id']] ?? null], $ambientes);
            if (! empty($f['sede'])) {
                $ambientes = array_values(array_filter($ambientes, fn ($a) => ($a['sede'] ?? 'SIN_SEDE') === $f['sede']));
            }
            $tarjetas = ConsultaPublicadaPresentacion::ocupacion($ambientes, $sesiones, $ahora->hour * 60 + $ahora->minute, (bool) $enVigencia);
            $vista = isset($f['fragmento']) ? 'panel-ocupacion-contenido' : 'panel-ocupacion';

            return response()->view('modules.gestion-horarios.'.$vista, compact('periodos', 'periodo', 'ahora', 'enVigencia', 'tarjetas'))->header('Cache-Control', 'no-store, private');
        } catch (QueryException $e) {
            report($e);

            return response()->view('modules.gestion-horarios.publicados-error', [], 503);
        }
    }

    private function consultaPublicados(): Builder
    {
        return DB::table('gestion_horarios.horario')
            ->where('estado', 'PUBLICADO')
            ->whereNotNull('publicado_en')
            ->select('id_horario', 'id_periodo', 'ambito', 'version', 'publicado_en')
            ->orderBy('id_horario');
    }

    public function create(): View
    {
        return view('modules.gestion-horarios.gestion-academica-pagina');
    }

    public function store(HorarioRequest $request): RedirectResponse
    {
        return redirect()->route('gestion-horarios.horarios');
    }
}
