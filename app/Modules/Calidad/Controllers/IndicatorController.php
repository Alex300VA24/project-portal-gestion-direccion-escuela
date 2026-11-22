<?php

namespace App\Modules\Calidad\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Calidad\Controllers\Concerns\ResolvesPeriod;
use App\Modules\Calidad\Requests\StoreMeasurementRequest;
use App\Modules\Calidad\Requests\ValidateMeasurementRequest;
use App\Modules\Calidad\Services\CalidadReadService;
use App\Modules\Calidad\Services\FrameworkService;
use App\Modules\Calidad\Services\IndicatorCatalogService;
use App\Modules\Calidad\Services\MeasurementService;
use App\Modules\Calidad\Support\Labels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Indicadores separados por marco de origen: Calidad UNT, ICACIT, SINEACE y Extras propuestos. */
final class IndicatorController extends Controller
{
    use ResolvesPeriod;

    public function index(string $marco, Request $request, CalidadReadService $read, FrameworkService $frameworks, IndicatorCatalogService $catalog): View
    {
        $key = Labels::marcoFromSlug($marco);
        abort_if($key === null, 404);

        $context = $this->periodContext($request, $read);
        $data = [
            ...$context,
            'marco' => $key,
            'frameworkInfo' => $frameworks->catalogStatus()->get($key),
            'databaseReady' => $frameworks->ready(),
        ];

        if (in_array($key, ['ICACIT', 'SINEACE'], true)) {
            $filters = [
                'q' => $request->string('q')->toString() ?: null,
                'estado' => $request->string('estado')->toString() ?: null,
                'tipo' => $request->string('tipo')->toString() ?: null,
            ];

            return view('modules.calidad.indicators.requirements', [
                ...$data,
                ...$catalog->requirementsTab($key, $context['periodId'], $filters),
                'filters' => $filters,
                'pendientes' => $frameworks->pendientes($key),
            ]);
        }

        $filters = $request->only(['q', 'proceso', 'frecuencia', 'formula', 'dato', 'meta', 'estado_dato', 'cohorte']);

        return view('modules.calidad.indicators.list', [...$data, ...$catalog->indicators($key, $context['periodId'], $filters), 'filters' => $filters]);
    }

    public function show(int $indicador, Request $request, CalidadReadService $read, FrameworkService $frameworks, IndicatorCatalogService $catalog): View
    {
        $context = $this->periodContext($request, $read);
        $detail = $catalog->detail($indicador, $context['periodId']);
        abort_if($detail === null, 404);

        return view('modules.calidad.indicators.show', [...$detail, ...$context, 'marco' => $detail['indicator']->marco, 'databaseReady' => $frameworks->ready()]);
    }

    public function storeMeasurement(int $indicador, StoreMeasurementRequest $request, MeasurementService $measurements): RedirectResponse
    {
        $result = $measurements->register([...$request->validated(), 'id_indicador' => $indicador], $request->user()->getKey());

        return redirect()
            ->route('calidad.indicators.show', ['indicador' => $indicador, 'periodo' => $request->integer('id_periodo')])
            ->with('status', ($result['created'] ? 'Medición registrada. ' : 'Medición corregida. ').$result['message']);
    }

    public function validateMeasurement(int $medicion, ValidateMeasurementRequest $request, MeasurementService $measurements): RedirectResponse
    {
        $measurements->validate($medicion, $request->validated('decision'), $request->user()->getKey());

        return back()->with('status', 'Estado del dato actualizado.');
    }
}
