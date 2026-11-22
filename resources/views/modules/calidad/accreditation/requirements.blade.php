@extends('layouts.calidad')

@section('title', 'Requisitos de acreditación')
@section('page-label', 'Requisitos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Requisitos de acreditación</h1><p>Criterios, atributos y estándares de ICACIT y SINEACE con su estado de alineamiento. Abra un requisito para vincular indicadores y evidencias o evaluarlo.</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        <div class="quality-notice is-warning" role="note"><strong>Catálogos preliminares.</strong><span>Provienen de la matriz de trabajo. Los criterios, evidencias e indicadores oficiales de SINEACE 2026 y el cuestionario ICACIT 2027 aún no están cargados.</span></div>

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
                <header class="quality-panel-heading"><div><h2 id="sec-{{ $key }}">{{ Labels::marco($key)['label'] }}</h2><p>{{ $nodes->count() }} requisitos</p></div><a href="{{ route('calidad.process-map.show', ['marco' => Labels::marco($key)['slug'], 'periodo' => $period?->id_periodo]) }}">Ver mapa</a></header>
                <div class="quality-table-wrap">
                    <table class="quality-table">
                        <thead><tr><th scope="col">Requisito</th><th scope="col">Vínculos</th><th scope="col">Con medición</th><th scope="col">Evidencias aprobadas</th><th scope="col">Estado</th><th scope="col">Evaluación humana</th></tr></thead>
                        <tbody>
                            @forelse ($nodes as $node)
                                <tr>
                                    <th scope="row"><span class="quality-code">{{ $node['code'] }}</span><a href="{{ route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]) }}">{{ $node['name'] }}</a><small>{{ Labels::requirementType($node['type']) }} · {{ Labels::verification($node['verification'])[0] }}</small></th>
                                    <td>{{ $node['links'] }}</td><td>{{ $node['measured'] }}</td><td>{{ $node['evidences'] }}</td>
                                    <td>@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])</td>
                                    <td>@include('modules.calidad.partials.status', ['pair' => Labels::evaluation($node['evaluation'])])</td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="quality-empty"><h3>Sin requisitos</h3><p>{{ $databaseReady ? 'Ningún requisito coincide con los filtros.' : 'Ejecute php artisan module:migrate calidad.' }}</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection
