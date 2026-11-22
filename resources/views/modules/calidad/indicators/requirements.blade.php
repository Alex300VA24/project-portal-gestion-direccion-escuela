@extends('layouts.calidad')

@section('title', 'Indicadores · '.\App\Modules\Calidad\Support\Labels::marco($marco)['label'])
@section('page-label', 'Indicadores')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $label = Labels::marco($marco)['label'];
        $slug = Labels::marco($marco)['slug'];
        $isSineace = $marco === 'SINEACE';
        $officialExpected = (int) ($frameworkInfo['alcance']['indicadores'] ?? 0);
    @endphp
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Indicadores</h1><p>{{ $isSineace ? 'Estándares SINEACE, los indicadores oficiales cuando estén cargados y verificados, y los indicadores UNT o propuestos que se reutilizan como apoyo.' : 'Criterios y atributos ICACIT enlazados a mediciones operativas. Un criterio no es un indicador: aquí se muestra con qué medición se apoya.' }}</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.indicators.framework', 'withExtras' => true])

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

        @if ($isSineace)
            <section class="quality-panel" aria-labelledby="official-title">
                <header class="quality-panel-heading"><div><h2 id="official-title">Indicadores oficiales SINEACE 2026</h2><p>Solo se muestran fichas oficiales cargadas y contrastadas con el anexo.</p></div>@include('modules.calidad.partials.status', ['pair' => Labels::verification($official_indicators->isEmpty() ? 'pendiente_validacion' : 'preliminar')])</header>
                @if ($official_indicators->isEmpty())
                    <div class="quality-empty">
                        <h3>Pendiente de verificación: 0 de {{ $officialExpected }} fichas oficiales cargadas</h3>
                        <p>No se muestran filas inventadas. Para cargarlas se necesita el anexo 2026 del modelo universitario con la definición, fórmula y valores de referencia de cada indicador.</p>
                    </div>
                @else
                    <div class="quality-table-wrap"><table class="quality-table"><thead><tr><th scope="col">Indicador</th><th scope="col">Validación</th><th scope="col">Frecuencia</th></tr></thead><tbody>
                        @foreach ($official_indicators as $row)<tr><th scope="row"><span class="quality-code">{{ $row['code'] }}</span><a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a></th><td>@include('modules.calidad.partials.status', ['pair' => Labels::verification($row['validation'])])</td><td>{{ $row['frequency'] ?? 'Por definir' }}</td></tr>@endforeach
                    </tbody></table></div>
                @endif
            </section>
        @endif

        <section class="quality-indicator-panel" aria-labelledby="req-title">
            <form method="GET" class="quality-filter-form" role="search" aria-label="Filtros de requisitos">
                <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
                <label class="quality-search"><span class="sr-only">Buscar requisito</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar por código o nombre…" autocomplete="off"></label>
                <label class="quality-select"><span>Estado</span><select name="estado" onchange="this.form.submit()"><option value="">Todos</option>@foreach (Labels::nodeStateOptions() as $value => $optionLabel)<option value="{{ $value }}" @selected($filters['estado'] === $value)>{{ $optionLabel }}</option>@endforeach</select></label>
                <label class="quality-select"><span>Tipo</span><select name="tipo" onchange="this.form.submit()"><option value="">Todos</option>@foreach (['criterio', 'estandar', 'atributo', 'otro'] as $type)<option value="{{ $type }}" @selected($filters['tipo'] === $type)>{{ Labels::requirementType($type) }}</option>@endforeach</select></label>
                <button class="quality-button" type="submit">Filtrar</button>
                <a class="quality-reset" href="{{ route('calidad.indicators.framework', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
            </form>
            <header class="quality-panel-heading"><div><h2 id="req-title">{{ $isSineace ? 'Estándares' : 'Criterios, atributos y exigencias' }} de {{ $label }}</h2><p>Los indicadores vinculados se muestran con su origen; el estado sale de vínculos, mediciones, evidencias y evaluación humana.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Requisito</th><th scope="col">Indicadores vinculados</th><th scope="col">Estado</th><th scope="col">Evaluación humana</th></tr></thead>
                    <tbody>
                        @forelse ($nodes as $node)
                            <tr>
                                <th scope="row"><span class="quality-code">{{ $node['code'] }}</span><a href="{{ route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]) }}">{{ $node['name'] }}</a><small>{{ Labels::requirementType($node['type']) }}@if ($node['verification'] !== 'verificado') · {{ Labels::verification($node['verification'])[0] }}@endif</small></th>
                                <td>
                                    <ul class="quality-chips">
                                        @forelse ($node['chips'] as $chip)<li><a class="quality-chip is-{{ $chip['marco'] === 'EXTRA' ? 'proposed' : 'unt' }}" href="{{ route('calidad.indicators.show', ['indicador' => $chip['id'], 'periodo' => $period?->id_periodo]) }}" title="{{ $chip['marco'] === 'EXTRA' ? 'Propuesto para '.$label : 'Origen: UNT' }} · {{ Labels::relation($chip['relation']) }} · {{ Labels::review($chip['review'])[0] }}">{{ $chip['code'] }}</a></li>@empty<li class="quality-chip-none">Sin indicadores</li>@endforelse
                                    </ul>
                                </td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::evaluation($node['evaluation'])])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="quality-empty"><h3>No hay requisitos para mostrar</h3><p>{{ $stats['total'] === 0 ? 'Ejecute php artisan module:migrate calidad para cargar el catálogo preliminar.' : 'Ningún requisito coincide con los filtros.' }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="support-title">
            <header class="quality-panel-heading"><div><h2 id="support-title">Indicadores de apoyo para {{ $label }}</h2><p>Reutilizan datos de UNT o son mediciones propuestas. Cada fila indica su origen y el nivel de la relación con el requisito.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Indicador</th><th scope="col">Origen</th><th scope="col">Requisitos vinculados</th><th scope="col">Definición</th></tr></thead>
                    <tbody>
                        @forelse ($supporting as $row)
                            <tr>
                                <th scope="row"><span class="quality-code">{{ $row['code'] }}</span><a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a></th>
                                <td>@if ($row['origin'] === 'EXTRA')<span class="quality-chip is-proposed">Propuesto para {{ $label }}</span>@else<span class="quality-chip is-unt">Origen: UNT</span>@endif</td>
                                <td>@foreach ($row['requirements'] as $req)<span class="quality-link-pill" title="{{ Labels::review($req['review'])[0] }}"><b>{{ $req['code'] }}</b> {{ Labels::relation($req['relation']) }}</span>@endforeach</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::verification($row['validation'])])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="quality-empty"><h3>Sin indicadores de apoyo</h3><p>Ningún indicador está vinculado todavía a requisitos de {{ $label }}.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($pendientes->isNotEmpty())
            <section class="quality-panel" aria-labelledby="pend-title">
                <header class="quality-panel-heading"><div><h2 id="pend-title">Pendientes de validación</h2><p>Documentos que faltan para tratar este catálogo como completo.</p></div></header>
                <div class="quality-table-wrap"><table class="quality-table"><thead><tr><th scope="col">Elemento</th><th scope="col">Documento requerido</th><th scope="col">Prioridad</th></tr></thead><tbody>
                    @foreach ($pendientes as $pendiente)<tr><th scope="row">{{ $pendiente->elemento }}<small>{{ $pendiente->codigo }}</small></th><td>{{ $pendiente->documento_requerido }}</td><td>{{ $pendiente->prioridad }}</td></tr>@endforeach
                </tbody></table></div>
            </section>
        @endif
    </div>
@endsection
