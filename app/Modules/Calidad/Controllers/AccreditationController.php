<?php

namespace App\Modules\Calidad\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Calidad\Controllers\Concerns\ResolvesPeriod;
use App\Modules\Calidad\Requests\EvaluateRequirementRequest;
use App\Modules\Calidad\Requests\ProposeEvidenceLinkRequest;
use App\Modules\Calidad\Requests\ProposeIndicatorLinkRequest;
use App\Modules\Calidad\Requests\ReviewLinkRequest;
use App\Modules\Calidad\Requests\StoreEvidenceRequest;
use App\Modules\Calidad\Requests\ValidateEvidenceRequest;
use App\Modules\Calidad\Services\CalidadReadService;
use App\Modules\Calidad\Services\EvidenceService;
use App\Modules\Calidad\Services\FrameworkService;
use App\Modules\Calidad\Services\IndicatorCatalogService;
use App\Modules\Calidad\Services\RequirementEvaluationService;
use App\Modules\Calidad\Services\RequirementMapService;
use App\Modules\Calidad\Services\TraceabilityService;
use App\Shared\Pagination\CollectionPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Requisitos, evidencias, brechas y mejora continua: la capa de acreditación del módulo. */
final class AccreditationController extends Controller
{
    use ResolvesPeriod;

    public function requirements(Request $request, CalidadReadService $read, FrameworkService $frameworks, RequirementMapService $requirements): View
    {
        $context = $this->periodContext($request, $read);
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'estado' => $request->string('estado')->toString() ?: null,
            'tipo' => $request->string('tipo')->toString() ?: null,
        ];
        $sections = collect(['ICACIT', 'SINEACE'])->mapWithKeys(fn (string $key): array => [$key => $requirements->nodes($key, $context['periodId'], $filters)]);

        return view('modules.calidad.accreditation.requirements', [
            ...$context,
            'sections' => $sections,
            'sectionPages' => $sections->map(fn ($nodes, string $key) => CollectionPage::make($nodes, 12, strtolower($key))),
            'filters' => $filters,
            'marco' => null,
            'databaseReady' => $frameworks->ready(),
        ]);
    }

    public function requirement(int $requisito, Request $request, CalidadReadService $read, FrameworkService $frameworks, RequirementMapService $requirements, IndicatorCatalogService $catalog, EvidenceService $evidence): View
    {
        $context = $this->periodContext($request, $read);
        $detail = $requirements->detail($requisito, $context['periodId']);
        abort_if($detail === null, 404);

        $marco = $detail['requirement']->marco;
        $detail['evidences'] = $detail['evidences']->filter(fn (object $row): bool => $evidence->canAccess($row, $request->user()))->values();

        return view('modules.calidad.accreditation.requirement', [
            ...$detail,
            ...$context,
            'marco' => $marco,
            'databaseReady' => $frameworks->ready(),
            'indicatorOptions' => collect(['UNT', 'EXTRA'])->flatMap(fn (string $key) => $catalog->indicatorRows($key, null))->map(fn (array $row): array => ['id' => $row['id'], 'label' => $row['code'].' — '.$row['name']])->values(),
            'evidenceOptions' => $evidence->list($request->user())->map(fn (object $row): array => ['id' => (int) $row->id_evidencia_acred, 'label' => '#'.$row->id_evidencia_acred.' — '.$row->titulo])->values(),
        ]);
    }

    public function evaluate(int $requisito, EvaluateRequirementRequest $request, RequirementEvaluationService $evaluations): RedirectResponse
    {
        $evaluations->evaluate($requisito, (int) $request->validated('id_periodo'), $request->validated('estado'), $request->validated('sustento'), $request->user()->getKey());

        return redirect()
            ->route('calidad.requirements.show', ['requisito' => $requisito, 'periodo' => $request->integer('id_periodo')])
            ->with('status', 'Evaluación registrada. Es un juicio humano con sustento; no equivale a acreditación oficial.');
    }

    public function proposeIndicatorLink(int $requisito, ProposeIndicatorLinkRequest $request, TraceabilityService $traceability): RedirectResponse
    {
        $traceability->proposeIndicatorLink($requisito, (int) $request->validated('id_indicador'), $request->validated('relacion'), $request->validated('justificacion'), $request->user()->getKey());

        return back()->with('status', 'Vínculo propuesto. Queda pendiente de revisión humana.');
    }

    public function reviewIndicatorLink(int $vinculo, ReviewLinkRequest $request, TraceabilityService $traceability): RedirectResponse
    {
        $traceability->reviewIndicatorLink($vinculo, $request->validated('decision'), $request->validated('relacion'), $request->validated('nota'), $request->user()->getKey());

        return back()->with('status', 'Vínculo revisado.');
    }

    public function proposeEvidenceLink(int $requisito, ProposeEvidenceLinkRequest $request, TraceabilityService $traceability): RedirectResponse
    {
        $traceability->proposeEvidenceLink($requisito, (int) $request->validated('id_evidencia_acred'), $request->validated('pertinencia'), $request->validated('justificacion'), $request->user()->getKey());

        return back()->with('status', 'Evidencia vinculada. Queda pendiente de aprobación.');
    }

    public function reviewEvidenceLink(int $vinculo, ReviewLinkRequest $request, TraceabilityService $traceability): RedirectResponse
    {
        $traceability->reviewEvidenceLink($vinculo, $request->validated('decision'), $request->validated('nota'), $request->user()->getKey());

        return back()->with('status', 'Vínculo de evidencia revisado.');
    }

    public function evidences(Request $request, CalidadReadService $read, FrameworkService $frameworks, EvidenceService $evidence): View
    {
        $context = $this->periodContext($request, $read);
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'estado' => $request->string('estado')->toString() ?: null,
        ];
        $evidences = $evidence->list($request->user(), $filters);

        return view('modules.calidad.accreditation.evidences', [
            ...$context,
            'evidences' => $evidences,
            'evidencePage' => CollectionPage::make($evidences),
            'filters' => $filters,
            'marco' => null,
            'databaseReady' => $frameworks->ready(),
        ]);
    }

    public function storeEvidence(StoreEvidenceRequest $request, EvidenceService $evidence, TraceabilityService $traceability): RedirectResponse
    {
        $userId = $request->user()->getKey();
        $id = $evidence->store($request->safe()->except(['archivo', 'id_requisito', 'pertinencia', 'justificacion']), $request->file('archivo'), $userId);

        if ($request->filled('id_requisito')) {
            $traceability->proposeEvidenceLink((int) $request->input('id_requisito'), $id, $request->input('pertinencia'), $request->input('justificacion'), $userId);
        }

        return redirect()->route('calidad.evidences')->with('status', "Evidencia #{$id} cargada. Queda pendiente de validación.");
    }

    public function validateEvidence(int $evidencia, ValidateEvidenceRequest $request, EvidenceService $evidences): RedirectResponse
    {
        $evidences->validate($evidencia, $request->validated('decision'), $request->validated('nota'), $request->user()->getKey());

        return back()->with('status', 'Evidencia actualizada.');
    }

    public function downloadEvidence(int $evidencia, Request $request, EvidenceService $evidences): StreamedResponse|RedirectResponse
    {
        $row = $evidences->find($evidencia);
        abort_if($row === null, 404);
        abort_unless($evidences->canAccess($row, $request->user()), 403);

        if ($row->tipo_fuente === 'url') {
            return redirect()->away($row->url_externa);
        }

        abort_unless($row->ruta_privada !== null && Storage::disk(EvidenceService::DISK)->exists($row->ruta_privada), 404);

        return Storage::disk(EvidenceService::DISK)->download($row->ruta_privada, $row->nombre_original ?? 'evidencia');
    }

    public function gaps(Request $request, CalidadReadService $read, FrameworkService $frameworks, RequirementMapService $requirements, IndicatorCatalogService $catalog): View
    {
        $context = $this->periodContext($request, $read);
        $nodes = collect(['ICACIT', 'SINEACE'])->flatMap(
            fn (string $key) => $requirements->nodes($key, $context['periodId'])->map(fn (array $node): array => [...$node, 'marco' => $key]),
        );
        $unt = $catalog->indicatorRows('UNT', $context['periodId']);
        $requirementGaps = $nodes->filter(fn (array $node): bool => in_array($node['state'], ['sin_indicador', 'sin_medicion', 'sin_evidencia', 'pendiente_carga'], true))->values();
        $unmeasured = $unt->whereNull('value')->values();

        return view('modules.calidad.accreditation.gaps', [
            ...$context,
            'requirementGaps' => $requirementGaps,
            'requirementPage' => CollectionPage::make($requirementGaps, 20, 'requisitos'),
            'unmeasuredPage' => CollectionPage::make($unmeasured, 20, 'indicadores'),
            'indicatorGaps' => [
                'unmeasured' => $unmeasured,
                'formula_pending' => $unt->where('validation', '!=', 'verificado')->count(),
                'without_target' => $unt->whereNull('target')->count(),
            ],
            'pendientes' => $frameworks->pendientes(),
            'marco' => null,
            'databaseReady' => $frameworks->ready(),
        ]);
    }

    public function improvements(Request $request, CalidadReadService $read, FrameworkService $frameworks): View
    {
        $plans = $read->improvementRows();

        return view('modules.calidad.accreditation.improvements', [
            ...$this->periodContext($request, $read),
            'plans' => $plans,
            'planPage' => CollectionPage::make($plans),
            'marco' => null,
            'databaseReady' => $frameworks->ready(),
        ]);
    }
}
