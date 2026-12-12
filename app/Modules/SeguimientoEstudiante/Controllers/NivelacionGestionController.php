<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\CriteriosNivelacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\NivelacionAutomatizacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\PerfilIngresoF1Service;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\ResultadosYCierreNivelacionService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\LotesSecretaria;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class NivelacionGestionController extends Controller
{
    public function index(
        Request $request,
        SeguimientoEstudianteService $seguimiento,
        AsignacionTutoriaService $asignaciones,
        LotesSecretaria $lotes,
    ): View {
        abort_unless(
            $request->user()->canAny(['seguimiento-estudiante.nivelacion.gestionar', 'seguimiento-estudiante.nivelacion.recepcion']),
            403,
        );
        $persona = $seguimiento->personaVinculada($request->user());
        $ambitos = $this->ambitosAccesibles($request->user(), $persona, $asignaciones, $lotes);
        abort_if($ambitos->isEmpty(), 403);

        $dimensiones = DB::table(CriteriosNivelacionService::DIMENSIONES)->orderBy('codigo')->get();

        return view('modules.seguimiento-estudiante.nivelacion.gestion', [
            'ambitos' => $ambitos,
            'dimensiones' => $dimensiones,
            'escuela' => null,
            'periodo' => null,
            'config' => null,
            'criteriosVigentes' => collect(),
            'incidencias' => collect(),
            'programas' => collect(),
            'perfiles' => collect(),
            'puedeGestionar' => false,
            'puedeRecepcionar' => false,
        ]);
    }

    public function mostrar(
        Request $request,
        SeguimientoEstudianteService $seguimiento,
        AsignacionTutoriaService $asignaciones,
        LotesSecretaria $lotes,
        CriteriosNivelacionService $criterios,
        int $escuela,
        int $periodo,
    ): View {
        abort_unless(
            $request->user()->canAny(['seguimiento-estudiante.nivelacion.gestionar', 'seguimiento-estudiante.nivelacion.recepcion']),
            403,
        );
        $persona = $seguimiento->personaVinculada($request->user());
        $ambitos = $this->ambitosAccesibles($request->user(), $persona, $asignaciones, $lotes);
        $puedeGestionar = $request->user()->can('seguimiento-estudiante.nivelacion.gestionar')
            && $asignaciones->ambitos($persona)->where(['ambito.id_escuela' => $escuela, 'ambito.id_periodo' => $periodo])->exists();
        $puedeRecepcionar = $request->user()->can('seguimiento-estudiante.nivelacion.recepcion')
            && ($this->ambitoSecretaria($lotes, $persona, $escuela, $periodo) || $puedeGestionar);

        abort_if(! $puedeGestionar && ! $puedeRecepcionar, 404);

        $config = $criterios->configuracion($escuela);
        $criteriosVigentes = $criterios->vigentes($escuela, $periodo);
        $dimensiones = DB::table(CriteriosNivelacionService::DIMENSIONES)->orderBy('codigo')->get();
        $incidencias = DB::table(PerfilIngresoF1Service::INCIDENCIAS)
            ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])
            ->orderByDesc('id')->limit(30)->get();
        $perfiles = DB::table(PerfilIngresoF1Service::PERFILES.' as p')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'p.id_estudiante')
            ->where(['p.id_escuela' => $escuela, 'p.id_periodo' => $periodo])
            ->orderByDesc('p.id_perfil')->limit(30)
            ->get(['p.*', 'e.codigo_universitario']);
        $programas = DB::table(NivelacionAutomatizacionService::PROGRAMAS.' as pr')
            ->join(CriteriosNivelacionService::DIMENSIONES.' as d', 'd.id_dimension', '=', 'pr.id_dimension')
            ->where(['pr.id_escuela' => $escuela, 'pr.id_periodo' => $periodo])
            ->orderByDesc('pr.id_programa')
            ->get(['pr.*', 'd.codigo as dimension_codigo', 'd.nombre as dimension_nombre']);

        return view('modules.seguimiento-estudiante.nivelacion.gestion', compact(
            'ambitos', 'escuela', 'periodo', 'config', 'criteriosVigentes', 'dimensiones', 'incidencias', 'perfiles', 'programas', 'puedeGestionar', 'puedeRecepcionar',
        ));
    }

    public function guardarConfiguracion(Request $request, CriteriosNivelacionService $criterios, int $escuela, int $periodo): RedirectResponse
    {
        $datos = $request->validate([
            'anio_inicio' => ['required', 'integer', 'min:2020', 'max:2100'],
            'id_periodo_inicio' => ['nullable', 'integer', 'exists:App\Shared\Models\Core\PeriodoAcademico,id_periodo'],
            'meta_eficacia_defecto' => ['required', 'numeric', 'min:0', 'max:100'],
            'revision' => ['required', 'integer', 'min:0'],
        ]);

        $criterios->actualizarConfiguracion(
            $request->user(),
            $escuela,
            (int) $datos['anio_inicio'],
            isset($datos['id_periodo_inicio']) ? (int) $datos['id_periodo_inicio'] : null,
            (float) $datos['meta_eficacia_defecto'],
            (int) $datos['revision'],
            $periodo,
        );

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', 'Configuración de nivelación actualizada.');
    }

    public function guardarCriterio(Request $request, CriteriosNivelacionService $criterios, int $escuela, int $periodo): RedirectResponse
    {
        $datos = $request->validate([
            'id_dimension' => ['required', 'integer', 'min:1'],
            'componente' => ['nullable', 'in:conocimientos,procedimental,actitudinal'],
            'escala_min' => ['required', 'numeric', 'min:0'],
            'escala_max' => ['required', 'numeric', 'gt:escala_min', 'max:999'],
            'umbral_bajo' => ['required', 'numeric'],
            'umbral_intermedio' => ['required', 'numeric'],
            'fuente_escala' => ['required', 'string', 'min:3', 'max:150'],
            'referencia_aprobacion' => ['nullable', 'string', 'min:5', 'max:250'],
            'autoridad' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:Borrador,Vigente'],
        ]);

        $criterios->registrarCriterio($request->user(), $escuela, $periodo, $datos);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', 'Criterio de diagnóstico F1 guardado.');
    }

    public function recepcionarF1Csv(
        Request $request,
        SeguimientoEstudianteService $seguimiento,
        AsignacionTutoriaService $asignaciones,
        LotesSecretaria $lotes,
        PerfilIngresoF1Service $f1,
        int $escuela,
        int $periodo,
    ): RedirectResponse {
        $this->exigirAmbitoRecepcion($request->user(), $seguimiento->personaVinculada($request->user()), $asignaciones, $lotes, $escuela, $periodo);
        $datos = $request->validate([
            'fuente' => ['required', 'string', 'max:120'],
            'referencia' => ['required', 'string', 'min:3', 'max:250'],
            'fecha_corte' => ['required', 'date'],
            'csv' => ['required', 'string', 'min:10'],
        ]);

        $res = $f1->importarCsv($request->user(), $escuela, $periodo, $datos['csv'], $datos);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', "F1 procesados: {$res['procesados']} (incompletos: {$res['incompletos']}).");
    }

    public function confirmarF1(Request $request, SeguimientoEstudianteService $seguimiento, PerfilIngresoF1Service $f1, int $escuela, int $periodo, int $estudiante): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $f1->confirmar($request->user(), $persona, $estudiante, $periodo, (int) $datos['version'], $escuela);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', 'Perfil de ingreso F1 confirmado.');
    }

    public function reevaluarF1(Request $request, SeguimientoEstudianteService $seguimiento, PerfilIngresoF1Service $f1, int $escuela, int $periodo, int $estudiante): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $f1->reevaluar($request->user(), $persona, $estudiante, $periodo, $escuela);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', 'Perfil de ingreso F1 reevaluado.');
    }

    public function crearPrograma(Request $request, SeguimientoEstudianteService $seguimiento, NivelacionAutomatizacionService $auto, int $escuela, int $periodo): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'id_dimension' => ['required', 'integer', 'min:1'],
            'nombre' => ['required', 'string', 'min:5', 'max:180'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'meta_eficacia' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'escala_min' => ['nullable', 'numeric', 'min:0'],
            'escala_max' => ['nullable', 'numeric', 'max:999'],
            'umbral_aprobatorio' => ['nullable', 'numeric'],
        ]);

        $auto->crearPrograma($request->user(), $persona, $escuela, $periodo, $datos);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', 'Programa de nivelación F2 creado.');
    }

    public function publicarPrograma(Request $request, SeguimientoEstudianteService $seguimiento, NivelacionAutomatizacionService $auto, int $escuela, int $periodo, int $programa): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $res = $auto->publicarPrograma($persona, $programa, $escuela, $periodo);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', "Programa publicado. Inscripciones obligatorias: {$res['inscritos']}, pendientes: {$res['pendientes']}.");
    }

    public function recepcionarResultados(
        Request $request,
        SeguimientoEstudianteService $seguimiento,
        AsignacionTutoriaService $asignaciones,
        LotesSecretaria $lotes,
        ResultadosYCierreNivelacionService $resultados,
        int $escuela,
        int $periodo,
        int $programa,
    ): RedirectResponse {
        $this->exigirAmbitoRecepcion($request->user(), $seguimiento->personaVinculada($request->user()), $asignaciones, $lotes, $escuela, $periodo);
        $datos = $request->validate([
            'fuente' => ['required', 'string', 'max:120'],
            'referencia' => ['required', 'string', 'min:3', 'max:250'],
            'observado_en' => ['required', 'date'],
            'csv' => ['required', 'string', 'min:10'],
        ]);

        $res = $resultados->importarCsv($request->user(), $programa, $datos['csv'], $datos, $escuela, $periodo);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', "Evaluaciones procesadas: {$res['procesadas']} (incompletas: {$res['incompletas']}).");
    }

    public function publicarCierreF3(Request $request, SeguimientoEstudianteService $seguimiento, ResultadosYCierreNivelacionService $resultados, int $escuela, int $periodo, int $programa): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $narrativa = $request->only(['contexto', 'metodologia', 'ejecucion', 'logros', 'analisis', 'conclusiones', 'recomendaciones', 'referencia']);
        $resultados->publicarCierreF3($request->user(), $persona, $programa, array_filter($narrativa), $escuela, $periodo);

        return redirect()->route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$escuela, $periodo])
            ->with('status', 'Cierre F3 publicado.');
    }

    public function inscribirVoluntario(Request $request, SeguimientoEstudianteService $seguimiento, NivelacionAutomatizacionService $auto, int $grupo): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate(['id_estudiante' => ['required', 'integer', 'min:1']]);
        $auto->inscribirVoluntario($persona, (int) $datos['id_estudiante'], $grupo);

        return back()->with('status', 'Inscripción voluntaria de nivelación registrada.');
    }

    /** @return Collection<int, object> */
    private function ambitosAccesibles(User $user, int $persona, AsignacionTutoriaService $asignaciones, LotesSecretaria $lotes): Collection
    {
        $lista = collect();
        if ($user->can('seguimiento-estudiante.nivelacion.gestionar')) {
            $lista = $lista->concat(
                $asignaciones->ambitos($persona)->orderBy('escuela.nombre')->orderByDesc('periodo.codigo')
                    ->get(['ambito.id_escuela', 'ambito.id_periodo', 'escuela.nombre as escuela', 'periodo.codigo as periodo']),
            );
        }
        if ($user->can('seguimiento-estudiante.nivelacion.recepcion')) {
            $lista = $lista->concat(
                $lotes->ambitos($persona)->orderBy('escuela.nombre')->orderByDesc('periodo.codigo')
                    ->get(['ambito.id_escuela', 'ambito.id_periodo', 'escuela.nombre as escuela', 'periodo.codigo as periodo']),
            );
        }

        return $lista->unique(fn ($a) => $a->id_escuela.':'.$a->id_periodo)->values();
    }

    private function ambitoSecretaria(LotesSecretaria $lotes, int $persona, int $escuela, int $periodo): bool
    {
        return $lotes->ambitos($persona)->where(['ambito.id_escuela' => $escuela, 'ambito.id_periodo' => $periodo])->exists();
    }

    private function exigirAmbitoRecepcion(
        User $user,
        int $persona,
        AsignacionTutoriaService $asignaciones,
        LotesSecretaria $lotes,
        int $escuela,
        int $periodo,
    ): void {
        $ok = $this->ambitoSecretaria($lotes, $persona, $escuela, $periodo)
            || ($user->can('seguimiento-estudiante.nivelacion.gestionar')
                && $asignaciones->ambitos($persona)->where(['ambito.id_escuela' => $escuela, 'ambito.id_periodo' => $periodo])->exists());
        abort_if(! $ok, 404);
    }
}
