@php
    $coverage = [
        [
            'title' => 'Indicadores UNT', 'total' => $unt['total'],
            'values' => [
                'Con resultado' => $unt['measured'], 'Fórmula verificada' => $unt['formula_verified'],
                'Con meta' => $unt['with_target'], 'Meta lograda' => $unt['targets_reached'],
            ],
        ],
        [
            'title' => 'Cobertura ICACIT', 'total' => $icacit['total'],
            'values' => [
                'Con indicador' => $icacit['with_indicator'], 'Con medición' => $icacit['with_measurement'],
                'Con evidencia aprobada' => $icacit['with_evidence'], 'Evaluados' => $icacit['evaluated'],
            ],
        ],
    ];
    $evidenceCurrent = max(0, $evidence['total'] - $evidence['pending_validation'] - $evidence['expired']);
    $otherPlans = max(0, $improvementTotals['plans'] - $improvementTotals['in_progress']);
@endphp

<section class="calidad-metrics" aria-label="Estadísticas de calidad">
    @foreach ($coverage as $metric)
        <article class="institution-panel calidad-metric-panel">
            <header class="institution-card-top">
                <h2>{{ $metric['title'] }}</h2>
                <x-calidad.detail :title="$metric['title']" label="Detalle" compact>
                    @if ($loop->first)
                        <p>{{ $unt['total'] }} de {{ $unt['expected'] }} indicadores del compendio están cargados. Las barras muestran cuántos tienen resultado, fórmula verificada, meta y meta alcanzada en el periodo.</p>
                    @else
                        <p>Las barras muestran la cobertura documental de los {{ $icacit['total'] }} requisitos del catálogo preliminar de ICACIT.</p>
                    @endif
                </x-calidad.detail>
            </header>
            <div class="calidad-coverage">
                @foreach ($metric['values'] as $label => $value)
                    <x-progress-row :label="$label" :value="$value" :total="$metric['total']" />
                @endforeach
            </div>
        </article>
    @endforeach

    <article class="institution-panel calidad-metric-panel">
        <header class="institution-card-top">
            <h2>Evidencias</h2>
            <x-calidad.detail title="Estado del repositorio" label="Detalle" compact>
                <dl>
                    <div><dt>Cargadas</dt><dd>{{ $evidence['total'] }}</dd></div>
                    <div><dt>Por validar</dt><dd>{{ $evidence['pending_validation'] }}</dd></div>
                    <div><dt>Vencidas</dt><dd>{{ $evidence['expired'] }}</dd></div>
                    <div><dt>Sin requisito vinculado</dt><dd>{{ $evidence['unlinked'] }}</dd></div>
                    <div><dt>Requisitos sin evidencia aprobada</dt><dd>{{ $gaps['without_evidence'] }}</dd></div>
                </dl>
            </x-calidad.detail>
        </header>
        @if ($evidence['total'] > 0)
            <x-calidad.donut :segments="[['Al día', $evidenceCurrent, 'success'], ['Por validar', $evidence['pending_validation'], 'warning'], ['Vencidas', $evidence['expired'], 'danger']]" :center="$evidence['total']" caption="Estado del repositorio" />
        @else
            <x-empty-state>Aún no hay evidencias registradas.</x-empty-state>
        @endif
        <footer><x-btn :href="route('calidad.evidences')" variant="compact">Gestionar evidencias</x-btn></footer>
    </article>

    <article class="institution-panel calidad-metric-panel">
        <header class="institution-card-top"><h2>Mejora continua</h2></header>
        @if ($improvementTotals['plans'] > 0)
            <x-calidad.donut :segments="[['En curso', $improvementTotals['in_progress'], 'info'], ['Otros', $otherPlans, 'neutral']]" :center="$improvementTotals['plans']" caption="Planes de mejora" />
            <div class="quality-plan-list">
                @foreach ($improvements as $plan)
                    <article><div><strong>{{ $plan['title'] }}</strong><small>{{ $plan['origin_code'] }} · {{ $plan['status'] }}</small></div><span>{{ number_format($plan['progress'], 0) }}%</span></article>
                @endforeach
            </div>
        @else
            <x-empty-state>Aún no hay planes de mejora registrados.</x-empty-state>
        @endif
        <footer><x-btn :href="route('calidad.improvements')" variant="compact">Ver planes</x-btn></footer>
    </article>
</section>
