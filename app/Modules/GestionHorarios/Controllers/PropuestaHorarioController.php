<?php

namespace App\Modules\GestionHorarios\Controllers;

use App\Modules\GestionHorarios\Services\ExportacionHorarios;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use App\Modules\GestionHorarios\Services\PresentacionPropuesta;
use App\Modules\GestionHorarios\Services\PropuestasHorarios;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PropuestaHorarioController
{
    public function exportar(Request $request, string $id, string $formato)
    {
        PlanificacionSedes::administrar($request->user());
        $p = (new PropuestasHorarios(DB::connection()))->leer($id);

        return $this->descargar($p, $this->filtros($request), $formato);
    }

    private function filtros(Request $request): array
    {
        return $request->validate(['periodo' => 'nullable|integer|min:1', 'sede' => 'nullable|in:TRUJILLO,VALLE_JEQUETEPEQUE', 'ciclo' => 'nullable|integer|between:1,10', 'seccion' => ['nullable', 'string', 'max:64', function ($atributo, $valor, $fallar) {
            if (! ctype_digit((string) $valor) && ! Str::isUuid($valor)) {
                $fallar('Seleccione una sección válida.');
            }
        }], 'docente' => 'nullable|integer|min:1', 'ambiente' => 'nullable|integer|min:1', 'descargar' => 'nullable|in:pdf,xlsx']);
    }

    public function consulta(Request $request)
    {
        try {
            $hayConjunta = DB::getSchemaBuilder()->hasTable('gestion_horarios.propuesta_sedes') && DB::table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('h.estado', 'PUBLICADO')->exists();
            if (! $hayConjunta) {
                return (new HorarioController)->consultarPublicados($request, true);
            }
            $periodoSolicitado = $request->validate(['periodo' => 'nullable|integer|min:1'])['periodo'] ?? null;

            $periodos = DB::table('gestion_horarios.horario as h')->join('core.periodo_academico as p', 'p.id_periodo', '=', 'h.id_periodo')->where('h.estado', 'PUBLICADO')->whereNotNull('h.publicado_en')->distinct()->orderByDesc('p.fecha_inicio')->get(['p.id_periodo', 'p.codigo', 'p.fecha_inicio']);
            $periodo = (int) ($periodoSolicitado ?? $periodos->first()?->id_periodo ?? 0);
            $id = DB::table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('h.estado', 'PUBLICADO')->whereNotNull('h.publicado_en')->where('p.id_periodo', $periodo)->orderByDesc('h.version')->value('p.id');
            if (! $id) {
                return (new HorarioController)->consultarPublicados($request, true);
            }
            $filtros = $this->filtros($request);
            $sedeEstudiante = null;
            if ($request->user()->hasRole('alumno', 'web') && DB::getSchemaBuilder()->hasTable('gestion_horarios.estudiante_sede')) {
                $sedes = DB::table('seguridad.usuario as u')->join('core.estudiante as e', 'e.id_persona', '=', 'u.id_persona')->join('gestion_horarios.estudiante_sede as es', 'es.id_estudiante', '=', 'e.id_estudiante')->where('u.correo_institucional', $request->user()->email)->whereRaw('upper(u.estado)=?', ['ACTIVO'])->distinct()->pluck('es.sede');
                if ($sedes->count() === 1 && array_key_exists($sedes->first(), PlanificacionSedes::SEDES)) {
                    $sedeEstudiante = $sedes->first();
                }
            }
            $filtros['sede'] = $filtros['sede'] ?? $sedeEstudiante ?? 'TRUJILLO';
            $propuesta = $id ? (new PropuestasHorarios(DB::connection()))->leer($id) : null;
            $datos = $propuesta ? (new PresentacionPropuesta(DB::connection()))->datos($propuesta, $filtros) : null;
            if ($propuesta && isset($filtros['descargar'])) {
                return $this->descargarDatos($datos, $filtros['descargar']);
            }

            return view('modules.gestion-horarios.consulta-propuesta', compact('periodos', 'periodo', 'propuesta', 'datos', 'filtros', 'sedeEstudiante'));
        } catch (QueryException $error) {
            report($error);

            return response()->view('modules.gestion-horarios.publicados-error', [], 503);
        }
    }

    private function descargar(array $p, array $f, string $formato)
    {
        return $this->descargarDatos((new PresentacionPropuesta(DB::connection()))->datos($p, $f), $formato);
    }

    private function descargarDatos(array $datos, string $formato)
    {
        abort_if($datos['sesiones']->isEmpty(), 422, 'No hay sesiones para los filtros seleccionados.');
        $exportar = new ExportacionHorarios(DB::connection());
        $bytes = $formato === 'pdf' ? $exportar->pdf($datos) : $exportar->xlsx($datos);
        $tipo = $formato === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response($bytes)->header('Content-Type', $tipo)->header('Content-Disposition', 'attachment; filename="horario-'.$datos['periodoSeleccionado']->codigo.'.'.$formato.'"')->header('Cache-Control', 'private, no-store');
    }
}
