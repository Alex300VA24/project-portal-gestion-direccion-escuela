<?php

namespace App\Modules\SeguimientoEstudiante\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SeguimientoEstudiante\Services\Indicadores\IndicadoresSeguimientoService;
use App\Modules\SeguimientoEstudiante\Services\Informes\InformeF7Service;
use App\Modules\SeguimientoEstudiante\Services\Prediccion\PilotoPredictivoService;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class InformesIndicadoresController extends Controller
{
    public function index(
        Request $request,
        SeguimientoEstudianteService $seguimiento,
        AsignacionTutoriaService $asignaciones,
        IndicadoresSeguimientoService $indicadores,
        PilotoPredictivoService $piloto,
    ): View {
        $persona = $seguimiento->personaVinculada($request->user());
        $ambitos = $asignaciones->ambitos($persona)->orderBy('escuela.nombre')->orderByDesc('periodo.codigo')
            ->get(['ambito.id_escuela', 'ambito.id_periodo', 'escuela.nombre as escuela', 'periodo.codigo as periodo']);

        $escuela = (int) ($request->integer('escuela') ?: ($ambitos->first()?->id_escuela ?? 0));
        $periodo = (int) ($request->integer('periodo') ?: ($ambitos->first()?->id_periodo ?? 0));

        $informes = $escuela > 0 && $periodo > 0
            ? DB::table(InformeF7Service::TABLA.' as f')->join('core.persona as p', 'p.id_persona', '=', 'f.id_persona')
                ->where(['f.id_escuela' => $escuela, 'f.id_periodo' => $periodo])
                ->orderByDesc('f.id')->limit(30)->get(['f.*', 'p.nombres', 'p.apellido_paterno'])
            : collect();
        $consolidados = $escuela > 0 && $periodo > 0
            ? DB::table(InformeF7Service::CONSOLIDADOS)->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])->orderByDesc('version')->get()
            : collect();
        $origenIndicadores = $escuela > 0 && $periodo > 0 ? $indicadores->calcularOrigen($escuela, $periodo) : [];
        $ultimoPiloto = $escuela > 0 && $periodo > 0 ? $piloto->ultimaValida($escuela, $periodo) : null;

        return view('modules.seguimiento-estudiante.informes.index', compact(
            'ambitos', 'escuela', 'periodo', 'informes', 'consolidados', 'origenIndicadores', 'ultimoPiloto',
        ));
    }

    public function guardarF7(Request $request, SeguimientoEstudianteService $seguimiento, InformeF7Service $f7, int $escuela, int $periodo): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'tipo' => ['required', 'in:Tutoria,Consejeria'],
            'fecha_desde' => ['required', 'date'],
            'fecha_hasta' => ['required', 'date', 'after_or_equal:fecha_desde'],
            'antecedentes' => ['nullable', 'string', 'max:4000'],
            'objetivos' => ['nullable', 'string', 'max:4000'],
            'resultados' => ['nullable', 'string', 'max:4000'],
            'conclusiones' => ['nullable', 'string', 'max:4000'],
            'recomendaciones' => ['nullable', 'string', 'max:4000'],
            'huella_esperada' => ['nullable', 'string', 'size:64'],
            'accion' => ['nullable', 'in:borrador,presentar'],
        ]);

        $presentar = ($datos['accion'] ?? 'borrador') === 'presentar';
        $f7->guardar($request->user(), $persona, $escuela, $periodo, $datos['tipo'], $datos, $presentar);

        return back()->with('status', $presentar ? 'Informe F7 presentado para revisión.' : 'Borrador F7 guardado.');
    }

    public function revisarF7(Request $request, SeguimientoEstudianteService $seguimiento, InformeF7Service $f7, int $informe): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'decision' => ['required', 'in:Recibido,Observado'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ]);

        $f7->revisar($request->user(), $persona, $informe, $datos['decision'], $datos['observacion'] ?? null);

        return back()->with('status', 'Revisión de informe F7 registrada.');
    }

    public function consolidarF7(Request $request, SeguimientoEstudianteService $seguimiento, InformeF7Service $f7, int $escuela, int $periodo): RedirectResponse
    {
        $persona = $seguimiento->personaVinculada($request->user());
        $datos = $request->validate([
            'tipo' => ['required', 'in:Tutoria,Consejeria,General'],
            'con_mejora' => ['nullable', 'boolean'],
            'titulo' => ['required_if:con_mejora,1', 'nullable', 'string', 'max:180'],
            'descripcion' => ['required_if:con_mejora,1', 'nullable', 'string', 'max:1000'],
            'hallazgo' => ['required_if:con_mejora,1', 'nullable', 'string', 'max:1000'],
            'accion_descripcion' => ['required_if:con_mejora,1', 'nullable', 'string', 'max:1000'],
            'fecha_limite' => ['required_if:con_mejora,1', 'nullable', 'date'],
        ]);

        $mejora = ! empty($datos['con_mejora']) ? [
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'],
            'hallazgo' => $datos['hallazgo'],
            'accion_descripcion' => $datos['accion_descripcion'],
            'fecha_limite' => $datos['fecha_limite'],
            'id_user_responsable' => (int) $request->user()->getKey(),
        ] : null;

        $f7->consolidar($request->user(), $persona, $escuela, $periodo, $datos['tipo'], $mejora);

        return back()->with('status', 'Consolidado F7 emitido.');
    }

    public function sincronizarCalidad(Request $request, IndicadoresSeguimientoService $indicadores, int $escuela, int $periodo): RedirectResponse
    {
        $encuesta = $request->filled(['satisfechos', 'encuestados'])
            ? ['satisfechos' => (float) $request->input('satisfechos'), 'encuestados' => (float) $request->input('encuestados')]
            : null;

        $indicadores->sincronizarACalidad($request->user(), $escuela, $periodo, $request->input('cohorte'), $encuesta);

        return back()->with('status', 'Mediciones proyectadas al módulo Calidad.');
    }

    public function ejecutarPiloto(Request $request, PilotoPredictivoService $piloto, int $escuela, int $periodo): RedirectResponse
    {
        $entrada = json_decode((string) $request->input('payload_json'), true, 512, JSON_THROW_ON_ERROR);
        $corrida = $piloto->ejecutar($request->user(), $escuela, $periodo, $entrada);

        return back()->with('status', "Piloto predictivo ejecutado ({$corrida->estado}).");
    }
}
