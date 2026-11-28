@extends('layouts.calidad')

@section('title', 'Requisitos de acreditación')
@section('page-label', 'Requisitos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <x-page-header title="Requisitos de acreditación" description="Criterios, atributos y estándares ICACIT y SINEACE.">
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <div class="q-hint" role="note"><x-calidad.icon name="warning" /><span>Catálogos preliminares.</span><x-calidad.detail title="Catálogos preliminares" eyebrow="Requisitos" label="Más info"><p>Provienen de la matriz de trabajo. Los criterios, evidencias e indicadores oficiales de SINEACE 2026 y el cuestionario ICACIT 2027 aún no están cargados.</p></x-calidad.detail></div>

        <section class="q-charts" aria-label="Estadísticas de requisitos">
            @foreach ($sections as $key => $nodes)
                @php $stateSegs = $nodes->groupBy('state')->map->count()->map(fn ($n, $k) => [Labels::nodeState($k)[0], $n, Labels::nodeState($k)[1]])->values()->all(); @endphp
                <article class="q-chart-card">
                    <header><span class="q-tile"><x-calidad.icon name="award" /></span><h2>{{ Labels::marco($key)['label'] }}</h2></header>
                    <x-calidad.donut :segments="$stateSegs" :center="$nodes->count()" caption="Estado de requisitos" />
                </article>
            @endforeach
        </section>

        <form method="GET" class="quality-map-tools" role="search" aria-label="Filtros de requisitos">
            <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
            <label class="quality-search"><span class="sr-only">Buscar requisito</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar por código o nombre…" autocomplete="off"></label>
            <label class="quality-select"><span>Estado</span><select name="estado" onchange="this.form.submit()"><option value="">Todos</option>@foreach (Labels::nodeStateOptions() as $value => $optionLabel)<option value="{{ $value }}" @selected($filters['estado'] === $value)>{{ $optionLabel }}</option>@endforeach</select></label>
            <label class="quality-select"><span>Tipo</span><select name="tipo" onchange="this.form.submit()"><option value="">Todos</option>@foreach (['criterio', 'estandar', 'atributo', 'otro'] as $type)<option value="{{ $type }}" @selected($filters['tipo'] === $type)>{{ Labels::requirementType($type) }}</option>@endforeach</select></label>
            <button class="quality-button" type="submit">Filtrar</button>
            <a class="quality-reset" href="{{ route('calidad.requirements', ['periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
        </form>

        @foreach ($sections as $key => $nodes)
            <section class="quality-panel" aria-labelledby="sec-{{ $key }}">
                <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="shield" /></span><div><h2 id="sec-{{ $key }}">{{ Labels::marco($key)['label'] }}</h2><p>{{ $nodes->count() }} requisitos</p></div></div><a href="{{ route('calidad.process-map.show', ['marco' => Labels::marco($key)['slug'], 'periodo' => $period?->id_periodo]) }}">Ver mapa</a></header>
                <div class="quality-table-wrap">
                    <table class="quality-table">
                        <thead><tr><th scope="col">Requisito</th><th scope="col" title="Vínculos"><x-calidad.icon name="link" /><span class="sr-only">Vínculos</span></th><th scope="col" title="Con medición"><x-calidad.icon name="indicator" /><span class="sr-only">Con medición</span></th><th scope="col" title="Evidencias aprobadas"><x-calidad.icon name="evidence" /><span class="sr-only">Evidencias aprobadas</span></th><th scope="col">Estado</th><th scope="col">Evaluación</th></tr></thead>
                        <tbody>
                            @forelse ($sectionPages[$key] as $node)
                                <tr>
                                    <th scope="row"><span class="quality-code">{{ $node['code'] }}</span><a href="{{ route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]) }}">{{ $node['name'] }}</a><small>{{ Labels::requirementType($node['type']) }}</small></th>
                                    <td>{{ $node['links'] }}</td><td>{{ $node['measured'] }}</td><td>{{ $node['evidences'] }}</td>
                                    <td>@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])</td>
                                    <td>@include('modules.calidad.partials.status', ['pair' => Labels::evaluation($node['evaluation'])])</td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="quality-empty"><x-calidad.icon name="shield" style="width:40px;height:40px" /><h3>Sin requisitos</h3></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <x-list-pagination :page="$sectionPages[$key]" label="{{ Labels::marco($key)['label'] }}" anchor="sec-{{ $key }}" />
            </section>
        @endforeach
    </div>
@endsection
