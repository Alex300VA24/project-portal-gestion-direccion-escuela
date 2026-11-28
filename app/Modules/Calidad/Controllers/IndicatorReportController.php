<?php

namespace App\Modules\Calidad\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Calidad\Controllers\Concerns\ResolvesPeriod;
use App\Modules\Calidad\Services\CalidadReadService;
use App\Modules\Calidad\Services\IndicatorReportService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class IndicatorReportController extends Controller
{
    use ResolvesPeriod;

    public const ROLES = ['director_escuela', 'secretaria', 'comite_calidad'];

    public function index(Request $request, CalidadReadService $read, IndicatorReportService $reports): View
    {
        $context = $this->periodContext($request, $read);
        $framework = $this->framework($request->query('marco'));

        return $this->builder($reports->build($framework, $context['periodId']), $context['periods'], [
            'periodo' => $context['periodId'],
            'historial' => 4,
            'modo' => 'reciente',
            'secciones' => array_keys($this->sections($framework)),
        ]);
    }

    public function preview(Request $request, CalidadReadService $read, IndicatorReportService $reports): View
    {
        [$report, $fields, $availablePeriods] = $this->resolve($request, $read, $reports);

        return $this->builder($report, $availablePeriods, $fields);
    }

    public function export(Request $request, CalidadReadService $read, IndicatorReportService $reports): Response
    {
        [$report, $fields] = $this->resolve($request, $read, $reports);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('modules.calidad.reports.pdf', [
            ...$report,
            'sections' => $fields['secciones'],
            'fields' => $fields,
            'generatedAt' => now('America/Lima'),
            'logos' => $this->logos(),
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $pdf->getCanvas()->page_text(503, 800, '{PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.2, 0.27, 0.37]);

        $filename = 'informe-indicadores-'.strtolower($report['framework']).'-'.Str::slug($report['period']->codigo).'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function resolve(Request $request, CalidadReadService $read, IndicatorReportService $reports): array
    {
        $framework = $this->framework($request->input('marco'));
        $periods = $read->periods();
        $validPeriodIds = $periods->pluck('id_periodo')->all();
        $fields = $request->validate([
            'marco' => ['required', Rule::in(['unt', 'icacit', 'sineace'])],
            'modo' => ['required', Rule::in(['reciente', 'comparar'])],
            'periodo' => ['exclude_if:modo,comparar', 'required', 'integer', Rule::in($validPeriodIds)],
            'periodos' => ['exclude_unless:modo,comparar', 'required', 'array', 'min:2', 'max:'.IndicatorReportService::MAX_HISTORY],
            'periodos.*' => ['integer', 'distinct', Rule::in($validPeriodIds)],
            'historial' => ['exclude_if:modo,comparar', 'required', 'integer', 'between:1,'.IndicatorReportService::MAX_HISTORY],
            'indicadores' => ['nullable', 'array', 'max:100'],
            'indicadores.*' => ['integer', 'distinct', 'min:1'],
            'secciones' => ['required', 'array', 'min:1'],
            'secciones.*' => ['string', 'distinct', Rule::in(array_keys($this->sections($framework)))],
            'titulo' => ['nullable', 'string', 'max:160'],
            'resumen_ejecutivo' => ['nullable', 'string', 'max:6000'],
            'analisis' => ['nullable', 'string', 'max:6000'],
            'conclusiones' => ['nullable', 'string', 'max:6000'],
            'recomendaciones' => ['nullable', 'string', 'max:6000'],
            'elaborado_por' => ['nullable', 'string', 'max:120'],
            'cargo_elabora' => ['nullable', 'string', 'max:120'],
            'aprobado_por' => ['nullable', 'string', 'max:120'],
            'cargo_aprueba' => ['nullable', 'string', 'max:120'],
        ], [
            'periodos.required' => 'Selecciona al menos dos periodos para comparar.',
            'periodos.min' => 'Selecciona al menos dos periodos para comparar.',
            'periodos.max' => 'Puedes comparar hasta seis periodos.',
            'secciones.required' => 'Selecciona al menos una sección del informe.',
        ]);

        $ids = array_map('intval', $fields['indicadores'] ?? []);
        $report = $reports->build($framework, $fields['periodo'] ?? null, $ids, $fields['historial'] ?? 4, $fields['periodos'] ?? []);
        if (count($ids) !== $report['indicators']->count()) {
            throw ValidationException::withMessages(['indicadores' => 'La selección contiene indicadores que no están disponibles para este marco.']);
        }
        if ($ids === [] && ($report['catalog']->isNotEmpty() || $report['requirements']->isEmpty() || ! in_array('alineamiento', $fields['secciones'], true))) {
            throw ValidationException::withMessages(['indicadores' => 'Selecciona al menos un indicador del marco.']);
        }

        return [$report, $fields, $periods];
    }

    private function builder(array $report, Collection $availablePeriods, array $fields): View
    {
        return view('modules.calidad.reports.builder', [
            ...$report,
            'availablePeriods' => $availablePeriods,
            'databaseReady' => $report['database_ready'],
            'marco' => $report['framework'],
            'selectedIds' => $report['indicators']->pluck('id')->all(),
            'sectionOptions' => $this->sections($report['framework']),
            'fields' => $fields,
        ]);
    }

    private function framework(mixed $value): string
    {
        return match ($value) {
            'icacit' => 'ICACIT',
            'sineace' => 'SINEACE',
            default => 'UNT',
        };
    }

    private function sections(string $framework): array
    {
        return $framework === 'UNT'
            ? array_diff_key(IndicatorReportService::SECTIONS, ['alineamiento' => true])
            : IndicatorReportService::SECTIONS;
    }

    /** @return array<string, ?string> */
    private function logos(): array
    {
        $encode = static function (string $path): ?string {
            return is_file($path) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path)) : null;
        };

        return [
            'unt' => $encode(public_path('img/calidad/logo-unt.png')),
            'informatica' => $encode(public_path('img/logo-informatica.png')),
            'bicentenario' => $encode(public_path('img/calidad/logo-bicentenario.png')),
        ];
    }
}
