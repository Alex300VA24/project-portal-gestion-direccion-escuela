@php
    use App\Modules\Calidad\Support\Labels;

    $includes = static fn (string $section): bool => in_array($section, $sections, true);
    $number = static fn ($value): string => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 4, ',', ''), '0'), ',');
    $origin = static fn (string $key): string => $key === 'EXTRA' ? 'Propuesto' : Labels::marco($key)['label'];
    $heading = fn (array $row): string => $row['code'].' · '.$row['name'];
    $title = $fields['titulo'] ?? 'Informe de indicadores · '.$framework_label;
    $section = 0;
@endphp

<h1 class="report-title">{{ $title }}</h1>
<p class="report-intro">
    Resultados para la <strong>{{ $school }}</strong>. Marco <strong>{{ $framework_label }}</strong>.
    Periodo de corte <strong>{{ $period?->codigo }}</strong>.
    @if ($periods->count() > 1) Periodos incluidos: {{ $periods->pluck('codigo')->implode(', ') }}. @endif
    @if (! empty($fields['elaborado_por'])) Elaborado por {{ $fields['elaborado_por'] }}. @endif
</p>
@if (! empty($framework_info))
    <p class="report-note">
        {{ $framework_info['edicion'] ?? '' }}@if (! empty($framework_info['norma'])) · {{ $framework_info['norma'] }}@endif
        @unless ($framework_info['complete']) · <strong>Catálogo parcial.</strong> @endunless
    </p>
@endif
<p class="report-note">Fuente de resultados: registros del Portal de Gestión de Dirección de Escuela. Se excluyen registros de demostración.
    @if ($framework !== 'UNT') El alineamiento documenta vínculos y evaluaciones registradas. La decisión de acreditación corresponde a la entidad acreditadora. @endif
</p>

@if ($includes('resumen'))
    <h2>{{ ++$section }}. Resumen ejecutivo</h2>
    @if (! empty($fields['resumen_ejecutivo']))
        <p class="report-text">{{ $fields['resumen_ejecutivo'] }}</p>
    @endif
    <p>Indicadores incluidos en {{ $period?->codigo }}: {{ $summary['total'] }}. Con resultado: {{ $summary['measured'] }}. Con al menos un resultado validado: {{ $summary['validated'] }}. Sin resultado: {{ $summary['without_data'] }}. Con meta o valor de referencia registrado: {{ $summary['with_target'] }}.</p>
    @if ($indicators->isNotEmpty())
        <table class="report-table">
            <thead><tr><th scope="col">Origen</th><th scope="col">Indicadores</th><th scope="col">Con resultado</th></tr></thead>
            <tbody>
                @foreach ($indicators->groupBy('origin') as $key => $group)
                    <tr><th scope="row">{{ $origin($key) }}</th><td>{{ $group->count() }}</td><td>{{ $group->filter(fn ($row) => $row['current']->whereNotNull('valor')->isNotEmpty())->count() }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endif

@if ($includes('resultados'))
    <h2>{{ ++$section }}. Resultados de indicadores</h2>
    <table class="report-table">
        <thead><tr><th scope="col" style="width: 34%">Indicador y origen</th><th scope="col">Cohorte</th><th scope="col">Resultado</th><th scope="col">Meta / referencia</th><th scope="col">Estado del dato</th></tr></thead>
        <tbody>
            @forelse ($indicators as $row)
                @foreach ($row['current']->whenEmpty(fn () => collect([null])) as $measurement)
                    <tr>
                        <th scope="row">{{ $heading($row) }} <small>{{ $origin($row['origin']) }}</small></th>
                        <td>{{ $measurement?->cohorte ?? '—' }}</td>
                        <td>{{ $number($measurement?->valor) }} @if ($measurement?->valor !== null)<small>{{ $row['unit'] }}</small>@endif</td>
                        <td>{{ $row['target'] === null ? '—' : trim($row['target_operator'].' '.$number($row['target'])) }}</td>
                        <td>{{ Labels::dataState($measurement?->estado_calidad)[0] }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="5">Sin indicadores disponibles en la selección.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif

@if ($includes('fichas'))
    <h2>{{ ++$section }}. Fichas técnicas</h2>
    @forelse ($indicators as $row)
        <table class="report-table report-ficha">
            <colgroup><col style="width: 24%"><col style="width: 76%"></colgroup>
            <thead><tr><th colspan="2">{{ $heading($row) }}</th></tr></thead>
            <tbody>
                <tr><th scope="row">Origen y proceso</th><td>{{ $origin($row['origin']) }} · {{ $row['process_name'] ?: 'Sin proceso asociado' }}</td></tr>
                @if ($row['objective'] || $row['definition'])
                    <tr><th scope="row">Finalidad</th><td>{{ $row['objective'] ?: $row['definition'] }}</td></tr>
                @endif
                <tr><th scope="row">Fórmula</th><td>{{ $row['formula'] ?: ($row['partial_formula'] ? 'Referencia parcial: '.$row['partial_formula'] : 'Pendiente de validación') }}. {{ Labels::verification($row['validation'])[0] }}.</td></tr>
                <tr><th scope="row">Unidad y frecuencia</th><td>{{ $row['unit'] }} · {{ $row['frequency'] ?: 'Por definir' }}</td></tr>
                <tr><th scope="row">Responsable</th><td>{{ $row['responsible_role'] ?: 'Por definir' }}</td></tr>
                <tr><th scope="row">Fuente</th><td>{{ $row['document_source'] ?: 'Sin fuente documental registrada' }}@if ($row['data_source']) · {{ $row['data_source'] }}@endif</td></tr>
                @if ($row['target'] !== null)
                    <tr><th scope="row">Meta / referencia</th><td>{{ trim($row['target_operator'].' '.$number($row['target'])) }} · {{ $row['target_source'] ?: 'Fuente por confirmar' }}</td></tr>
                @endif
                @foreach ($row['current'] as $measurement)
                    <tr>
                        <th scope="row">Medición {{ $measurement->cohorte }}</th>
                        <td>Numerador {{ $number($measurement->numerador) }} · Denominador {{ $number($measurement->denominador) }} · Origen {{ ucfirst($measurement->origen_datos) }} @if ($measurement->version !== null) · Versión de cálculo {{ $measurement->version }} @endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p>Sin fichas para la selección.</p>
    @endforelse
@endif

@if ($includes('tendencia'))
    <h2>{{ ++$section }}. Tendencia histórica</h2>
    <table class="report-table">
        <thead><tr><th scope="col" style="width: 33%">Indicador</th>@foreach ($periods as $item)<th scope="col">{{ $item->codigo }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($indicators as $row)
                <tr>
                    <th scope="row">{{ $heading($row) }} <small>{{ $row['unit'] }}</small></th>
                    @foreach ($periods as $item)
                        <td>
                            @forelse ($row['history']->get($item->id_periodo, collect()) as $measurement)
                                <div>@if ($measurement->cohorte)<small>{{ $measurement->cohorte }}</small>@endif {{ $number($measurement->valor) }}</div>
                            @empty — @endforelse
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ $periods->count() + 1 }}">Sin indicadores disponibles en la selección.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif

@if ($includes('alineamiento'))
    <h2>{{ ++$section }}. Alineamiento con requisitos</h2>
    <table class="report-table">
        <thead><tr><th scope="col" style="width: 37%">Requisito y fuente</th><th scope="col">Indicadores seleccionados vinculados</th><th scope="col">Evaluación registrada</th></tr></thead>
        <tbody>
            @forelse ($requirements as $node)
                <tr>
                    <th scope="row">{{ $node['code'] }} · {{ $node['name'] }}<small>{{ Labels::requirementType($node['type']) }} · {{ Labels::verification($node['verification'])[0] }}@if ($node['source']) · {{ $node['source'] }}@endif</small></th>
                    <td>
                        @forelse ($node['chips']->whereIn('id', $indicators->pluck('id')) as $link)
                            <div>{{ $link['code'] }} · {{ $origin($link['marco']) }}<small>{{ Labels::relation($link['relation']) }} · {{ Labels::review($link['review'])[0] }}</small></div>
                        @empty Sin vínculos en la selección. @endforelse
                    </td>
                    <td>{{ Labels::evaluation($node['evaluation'])[0] }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Sin requisitos disponibles para este marco.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif

@if ($includes('brechas'))
    <h2>{{ ++$section }}. Brechas y datos pendientes</h2>
    <p>En el periodo de corte, {{ $summary['without_data'] }} indicadores seleccionados carecen de resultado. {{ $summary['measured'] - $summary['validated'] }} tienen resultados sin ninguna medición validada.</p>
    @if ($pending->isNotEmpty())
        <table class="report-table">
            <thead><tr><th scope="col">Pendiente del catálogo</th><th scope="col">Acción / documento requerido</th></tr></thead>
            <tbody>
                @foreach ($pending as $item)
                    <tr><th scope="row">{{ $item->elemento }}<small>{{ $item->codigo }} · Prioridad {{ $item->prioridad }}</small></th><td>{{ $item->accion }} @if ($item->documento_requerido)<small>{{ $item->documento_requerido }}</small>@endif</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endif

@if ($includes('analisis'))
    <h2>{{ ++$section }}. Análisis de resultados</h2>
    <p class="report-text">{{ $fields['analisis'] ?? 'Pendiente de redacción por el equipo responsable.' }}</p>
@endif

@if ($includes('acciones'))
    <h2>{{ ++$section }}. Acciones de mejora registradas</h2>
    <table class="report-table">
        <thead><tr><th scope="col" style="width: 21%">Origen</th><th scope="col" style="width: 38%">Plan / acción registrada</th><th scope="col">Responsable</th><th scope="col">Plazo y estado</th></tr></thead>
        <tbody>
            @forelse ($improvements as $item)
                <tr><td>{{ $item->indicator_code ?? $item->requirement_code }}</td><th scope="row">{{ $item->titulo }}<small>{{ $item->descripcion ?? 'Plan sin acciones detalladas' }}</small></th><td>{{ $item->action_owner ?? $item->plan_owner ?? 'Por asignar' }}</td><td>{{ $item->fecha_limite ?? $item->fecha_fin ?? 'Sin fecha' }}<small>{{ $item->action_state ?? $item->plan_state }}</small></td></tr>
            @empty
                <tr><td colspan="4">Sin acciones o planes registrados para el alcance del informe.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif

@if ($includes('conclusiones'))
    <h2>{{ ++$section }}. Conclusiones y recomendaciones</h2>
    <p class="report-text">{{ $fields['conclusiones'] ?? 'Pendiente de validación por el equipo responsable.' }}</p>
    @if (! empty($fields['recomendaciones']))
        <h3>Recomendaciones</h3>
        <p class="report-text">{{ $fields['recomendaciones'] }}</p>
    @endif
@endif

@if ($includes('firmas'))
    <table class="report-signatures" aria-label="Firmas">
        <tbody><tr>
            <td><div>Elaborado por<br><strong>{{ $fields['elaborado_por'] ?? '' }}</strong><br>{{ $fields['cargo_elabora'] ?? '' }}</div></td>
            <td><div>Aprobado por<br><strong>{{ $fields['aprobado_por'] ?? '' }}</strong><br>{{ $fields['cargo_aprueba'] ?? '' }}</div></td>
        </tr></tbody>
    </table>
@endif
