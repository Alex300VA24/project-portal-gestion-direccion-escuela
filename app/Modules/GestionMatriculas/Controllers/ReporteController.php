<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Services\CasosNoRegulares;
use App\Modules\GestionMatriculas\Services\ReporteNoRegular;
use App\Modules\GestionMatriculas\Support\Catalogos;
use App\Modules\GestionMatriculas\Support\Periodos;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class ReporteController extends Controller
{
    public function index(Request $request, ReporteNoRegular $reporte, CasosNoRegulares $casos): View
    {
        $filtros = $this->filtros($request);

        return view('modules.gestion-matriculas.coordinacion.reportes', [
            ...$reporte->datos($filtros),
            'filtros' => $filtros,
            'periodos' => Periodos::todos(),
            'cursos' => $casos->cursosDelPlan(),
            'estados' => Catalogos::ESTADOS,
        ]);
    }

    public function exportar(Request $request, string $formato, ReporteNoRegular $reporte): Response
    {
        $datos = $reporte->datos($this->filtros($request));
        $nombre = 'matricula-no-regular-'.now()->format('Ymd-His');

        if ($formato === 'pdf') {
            return response($reporte->pdf($datos), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"{$nombre}.pdf\""]);
        }

        return response($reporte->excel($datos), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$nombre}.xlsx\"",
        ]);
    }

    /** @return array{periodo: ?int, estado: ?string, curso: ?int, veces: ?int, buscar: ?string} */
    private function filtros(Request $request): array
    {
        $estado = $request->query('estado');

        return [
            'periodo' => $request->has('periodo') ? ($request->integer('periodo') ?: null) : Periodos::actual(),
            'estado' => in_array($estado, Catalogos::ESTADOS, true) ? $estado : null,
            'curso' => $request->integer('curso') ?: null,
            'veces' => in_array($request->integer('veces'), [2, 3], true) ? $request->integer('veces') : null,
            'buscar' => $request->query('buscar'),
        ];
    }
}
