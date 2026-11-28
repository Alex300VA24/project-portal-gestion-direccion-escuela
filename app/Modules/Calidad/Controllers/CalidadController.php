<?php

namespace App\Modules\Calidad\Controllers;

use App\Modules\Calidad\Controllers\Concerns\ResolvesPeriod;
use App\Modules\Calidad\Requests\CalidadRequest;
use App\Modules\Calidad\Services\CalidadReadService;
use App\Modules\Calidad\Services\CalidadService;
use App\Modules\Calidad\Services\DashboardService;
use App\Shared\Controllers\ModuleController;
use App\Shared\Pagination\CollectionPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CalidadController extends ModuleController
{
    use ResolvesPeriod;

    protected const MODULE = 'Calidad';

    protected const SCHEMA = 'calidad';

    protected const VIEW = 'modules.calidad.index';

    public function home(Request $request, DashboardService $dashboard, CalidadReadService $read): View
    {
        $context = $this->periodContext($request, $read);

        return view('modules.calidad.home', [
            'module' => self::MODULE,
            'schema' => self::SCHEMA,
            ...$dashboard->overview($context['periodId']),
        ]);
    }

    /** Enlace anterior `/calidad/mapa-procesos`: ahora cada marco tiene su ruta. */
    public function legacyProcessMap(Request $request): RedirectResponse
    {
        return redirect()->route('calidad.process-map.show', ['marco' => 'unt', ...$request->query()]);
    }

    /** Enlace anterior `/calidad/indicadores`: ahora cada marco tiene su ruta. */
    public function legacyIndicators(Request $request): RedirectResponse
    {
        return redirect()->route('calidad.indicators.framework', ['marco' => 'unt', ...$request->query()]);
    }

    public function documents(Request $request, CalidadReadService $service): View
    {
        $data = $service->documents(
            $request->string('tipo')->toString() ?: 'silabo',
            $request->integer('periodo') ?: null,
            $request->integer('ciclo') ?: null,
        );

        return view('modules.calidad.documents', [
            'module' => self::MODULE,
            'schema' => self::SCHEMA,
            ...$data,
            'documents' => CollectionPage::make($data['documents']),
        ]);
    }

    public function store(CalidadRequest $request, CalidadService $service): RedirectResponse
    {
        $service->handle($request->validated());

        return redirect()
            ->route('calidad.index')
            ->with('status', 'Registro procesado.');
    }
}
