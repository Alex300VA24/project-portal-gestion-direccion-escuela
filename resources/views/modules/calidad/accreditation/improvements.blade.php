@extends('layouts.calidad')

@section('title', 'Mejora continua')
@section('page-label', 'Mejora continua')

@section('content')
    <div class="quality-page">
        <x-page-header title="Mejora continua" description="Planes de mejora y su avance." />

        <section class="quality-panel quality-repository" aria-labelledby="plans-title">
            <header><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="cycle" /></span><div><h2 id="plans-title">Planes de mejora</h2><small>{{ $plans->count() }} registrados</small></div></div></header>
            @if ($plans->isNotEmpty())
                @php
                    $planStatus = $plans->groupBy('status')->map->count()->map(fn ($n, $k) => [$k, $n, 'info'])->values()->all();
                    $avg = round($plans->avg('progress'));
                @endphp
                <div class="q-charts q-charts-pad">
                    <div class="q-chart-card"><x-calidad.donut :segments="$planStatus" :center="$plans->count()" caption="Por estado" /></div>
                    <div class="q-chart-card"><x-calidad.bars caption="Avance por plan" suffix="%" :items="$plans->take(8)->map(fn ($p) => [\Illuminate\Support\Str::limit($p['origin_code'], 16), (int) round($p['progress']), $p['progress'] >= 100 ? 'success' : 'info', 100])->values()->all()" /></div>
                    <div class="q-chart-card"><div class="q-big"><b>{{ $avg }}%</b><small>avance promedio</small></div><div class="q-bar" style="margin-top:10px"><i class="is-success" style="width: {{ $avg }}%"></i></div></div>
                </div>
            @endif
            <div class="quality-improvement-grid">
                @forelse ($planPage as $plan)
                    <article>
                        <header><span class="quality-code">{{ $plan['origin_code'] }}</span><span class="quality-status is-neutral">{{ $plan['status'] }}</span></header>
                        <h2>{{ $plan['title'] }}</h2>
                        <div class="quality-plan-progress"><span><strong>{{ number_format($plan['progress'], 0) }}%</strong><small>{{ $plan['action_count'] }} acciones</small></span><div><i style="width: {{ $plan['progress'] }}%"></i></div></div>
                        <footer><span><x-calidad.icon name="calendar" style="width:14px;height:14px;vertical-align:-2px" /> {{ $plan['period_code'] }}</span><x-calidad.detail :title="$plan['title']" :eyebrow="$plan['origin_code']" label="Detalle" compact><p>{{ $plan['description'] }}</p><dl><div><dt>Periodo</dt><dd>{{ $plan['period_code'] }}</dd></div><div><dt>Inicio</dt><dd>{{ $plan['starts_at'] }}</dd></div><div><dt>Cierre</dt><dd>{{ $plan['ends_at'] ?? 'Sin fecha de cierre' }}</dd></div><div><dt>Acciones</dt><dd>{{ $plan['action_count'] }}</dd></div></dl></x-calidad.detail></footer>
                    </article>
                @empty
                    <div class="quality-empty"><x-calidad.icon name="cycle" style="width:40px;height:40px" /><h3>Sin planes de mejora</h3></div>
                @endforelse
            </div>
            <x-list-pagination :page="$planPage" label="Planes de mejora" anchor="plans-title" />
        </section>
    </div>
@endsection
