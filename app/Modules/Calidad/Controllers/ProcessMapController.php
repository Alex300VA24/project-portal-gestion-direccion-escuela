<?php

namespace App\Modules\Calidad\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Calidad\Controllers\Concerns\ResolvesPeriod;
use App\Modules\Calidad\Services\AccreditationRoadmapService;
use App\Modules\Calidad\Services\CalidadReadService;
use App\Modules\Calidad\Services\FrameworkService;
use App\Modules\Calidad\Services\ProcessMapService;
use App\Modules\Calidad\Services\RequirementMapService;
use App\Modules\Calidad\Support\Labels;
use App\Shared\Pagination\CollectionPage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Mapa de procesos separado por marco: Calidad UNT (institucional), ICACIT y SINEACE (alineamiento). */
final class ProcessMapController extends Controller
{
    use ResolvesPeriod;

    public function show(string $marco, Request $request, CalidadReadService $read, FrameworkService $frameworks, ProcessMapService $processes, RequirementMapService $requirements, AccreditationRoadmapService $roadmap): View
    {
        $key = Labels::marcoFromSlug($marco);
        abort_unless(in_array($key, ['UNT', 'ICACIT', 'SINEACE'], true), 404);

        $context = $this->periodContext($request, $read);
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'estado' => $request->string('estado')->toString() ?: null,
            'responsable' => $request->string('responsable')->toString() ?: null,
        ];

        $data = [
            ...$context,
            'marco' => $key,
            'frameworkInfo' => $frameworks->catalogStatus()->get($key),
            'filters' => $filters,
            'databaseReady' => $frameworks->ready(),
            'roadmapSteps' => $roadmap->steps($key),
            'roadmapSources' => $roadmap->sources($key),
        ];

        if ($key === 'UNT') {
            return view('modules.calidad.process-map.unt', [
                ...$data,
                'processes' => $processes->processes($context['periodId'], $filters),
                'responsibles' => $processes->processes($context['periodId'])->pluck('responsible')->unique()->sort()->values(),
            ]);
        }

        $nodes = $requirements->nodes($key, $context['periodId'], $filters);

        return view('modules.calidad.process-map.requirements', [
            ...$data,
            'tree' => CollectionPage::make($requirements->tree($nodes), 8),
            'stats' => $requirements->stats($requirements->nodes($key, $context['periodId'])),
            'pendientes' => $frameworks->pendientes($key),
        ]);
    }

    public function process(int $proceso, Request $request, CalidadReadService $read, ProcessMapService $processes, FrameworkService $frameworks): View
    {
        $context = $this->periodContext($request, $read);
        $detail = $processes->detail($proceso, $context['periodId']);
        abort_if($detail === null, 404);

        return view('modules.calidad.process-map.process', [...$detail, ...$context, 'marco' => 'UNT', 'databaseReady' => $frameworks->ready()]);
    }

    public function crosswalk(Request $request, CalidadReadService $read, RequirementMapService $requirements, FrameworkService $frameworks): View
    {
        $context = $this->periodContext($request, $read);
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'review' => $request->string('revision')->toString() ?: null,
            'relation' => $request->string('relacion')->toString() ?: null,
        ];

        $crosswalk = $requirements->crosswalk($filters);

        return view('modules.calidad.process-map.crosswalk', [
            ...$context,
            ...$crosswalk,
            'rowPage' => CollectionPage::make($crosswalk['rows'], 12),
            'filters' => $filters,
            'marco' => null,
            'databaseReady' => $frameworks->ready(),
        ]);
    }
}
