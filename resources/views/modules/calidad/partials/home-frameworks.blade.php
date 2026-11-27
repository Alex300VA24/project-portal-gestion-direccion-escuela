@php
    use App\Modules\Calidad\Support\Labels;

    $frames = [
        [
            'title' => 'Calidad UNT', 'key' => 'UNT',
            'icon' => 'M3 21h18M5 21V10M19 21V10M9 21v-6h6v6M2 10l10-6 10 6',
            'description' => $unt['total'].' de '.$unt['expected'].' indicadores del compendio disponibles.',
            'metrics' => ['Con resultado' => $unt['measured'], 'Fórmulas' => $unt['formula_verified'], 'Con meta' => $unt['with_target']],
            'detail' => [
                'Con resultado en el periodo' => $unt['measured'],
                'Fórmulas verificadas' => $unt['formula_verified'].' de '.$unt['total'],
                'Con meta definida' => $unt['with_target'],
                'Meta alcanzada' => $unt['targets_reached'],
            ],
            'map' => 'Mapa institucional', 'indicators' => 'Indicadores',
        ],
        [
            'title' => 'ICACIT', 'key' => 'ICACIT',
            'icon' => 'M12 3a6 6 0 1 0 0 12 6 6 0 0 0 0-12ZM8.5 14 7 22l5-3 5 3-1.5-8',
            'description' => $icacit['total'].' requisitos del catálogo preliminar (ciclo 2027).',
            'metrics' => ['Con indicador' => $icacit['with_indicator'], 'Medidos' => $icacit['with_measurement'], 'Con evidencia' => $icacit['with_evidence']],
            'detail' => [
                'Con indicador vinculado' => $icacit['with_indicator'],
                'Con medición' => $icacit['with_measurement'],
                'Con evidencia aprobada' => $icacit['with_evidence'],
                'Evaluados por personas' => $icacit['evaluated'],
            ],
            'map' => 'Mapa', 'indicators' => 'Criterios',
        ],
        [
            'title' => 'SINEACE', 'key' => 'SINEACE',
            'icon' => 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6zM9 12l2 2 4-4',
            'description' => $sineace['total'].' estándares cargados. El detalle del catálogo sigue pendiente.',
            'metrics' => ['Estándares' => $sineace['total']],
            'detail' => collect($catalog->get('SINEACE')['items'] ?? [])
                ->mapWithKeys(fn ($item) => [$item['label'] => $item['loaded'].' de '.$item['expected']])->all(),
            'map' => 'Mapa', 'indicators' => 'Estándares',
        ],
    ];
@endphp

<section class="calidad-frameworks" aria-label="Resumen por marco">
    @foreach ($frames as $frame)
        @php
            [$statusLabel, $statusTone] = Labels::verification($catalog->get($frame['key'])['verificacion'] ?? null);
            $metrics = collect($frame['metrics'])->map(fn ($value, $label) => ['label' => $label, 'value' => $value])->values()->all();
            $params = ['marco' => Labels::marco($frame['key'])['slug']];
        @endphp
        <x-frame-card :title="$frame['title']" :description="$frame['description']" :icon="$frame['icon']" :items="$metrics">
            <x-slot:status><x-status-pill :tone="$statusTone">{{ $statusLabel }}</x-status-pill></x-slot:status>
            <x-slot:actions>
                <x-btn :href="route('calidad.process-map.show', $params)" variant="compact">{{ $frame['map'] }}</x-btn>
                <x-btn :href="route('calidad.indicators.framework', $params)" variant="compact">{{ $frame['indicators'] }}</x-btn>
                <x-calidad.detail :title="$frame['title']" label="Detalle" compact>
                    <dl>@foreach ($frame['detail'] as $detailLabel => $detailValue)<div><dt>{{ $detailLabel }}</dt><dd>{{ $detailValue }}</dd></div>@endforeach</dl>
                    @if ($frame['key'] === 'SINEACE')<p>Criterios, evidencias e indicadores oficiales pendientes de carga.</p>@endif
                </x-calidad.detail>
            </x-slot:actions>
        </x-frame-card>
    @endforeach
</section>
