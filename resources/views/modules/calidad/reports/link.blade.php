@if (auth()->user()?->hasAnyRole(\App\Modules\Calidad\Controllers\IndicatorReportController::ROLES))
    <a class="institution-btn institution-btn--primary" href="{{ route('calidad.indicators.reports.builder', ['marco' => $reportFramework, 'periodo' => $period?->id_periodo]) }}">Construir informe</a>
@endif
