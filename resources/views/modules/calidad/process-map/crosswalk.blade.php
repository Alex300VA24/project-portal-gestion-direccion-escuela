@extends('layouts.calidad')

@section('title', 'Correspondencias · Mapa de procesos')
@section('page-label', 'Mapa de procesos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <x-page-header title="Comparador de correspondencias">
            <x-slot:beforeTitle>
                <a class="quality-back" href="{{ route('calidad.process-map.show', ['marco' => 'unt', 'periodo' => $period?->id_periodo]) }}">← Mapa de procesos</a>
            </x-slot:beforeTitle>
            <p>Qué indicadores apoyan a cada requisito.</p>
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <div class="q-hint" role="note">
            <x-calidad.icon name="warning" /><span>Correspondencias preliminares.</span>
            <x-calidad.detail title="Correspondencias preliminares" eyebrow="Comparador" label="Más info"><p>Provienen de la matriz de trabajo y se cargaron como relación «contextual» pendiente de revisión. Solo una persona autorizada puede aprobarlas o cambiar su nivel; ninguna prueba cumplimiento.</p></x-calidad.detail>
        </div>

        @if ($rows->isNotEmpty())
            @php
                $cells = $rows->flatMap(fn ($r) => collect($r['cells']));
                $byRel = $cells->groupBy('relation')->map->count();
                $byRev = $cells->groupBy('review')->map->count();
            @endphp
            <section class="q-charts" aria-label="Estadísticas de correspondencias">
                <article class="q-chart-card"><header><span class="q-tile"><x-calidad.icon name="link" /></span><h2>Relación</h2></header><x-calidad.donut :segments="[['Directa', (int) $byRel->get('directa', 0), 'success'], ['Parcial', (int) $byRel->get('parcial', 0), 'info'], ['Contextual', (int) $byRel->get('contextual', 0), 'neutral']]" :center="$cells->count()" caption="Vínculos" /></article>
                <article class="q-chart-card"><header><span class="q-tile is-warning"><x-calidad.icon name="check" /></span><h2>Revisión</h2></header><x-calidad.donut :segments="[['Aprobada', (int) $byRev->get('aprobada', 0), 'success'], ['Pendiente', (int) $byRev->get('pendiente', 0), 'warning'], ['Rechazada', (int) $byRev->get('rechazada', 0), 'danger']]" :center="$cells->count()" caption="Vínculos" /></article>
            </section>
        @endif

        <form method="GET" class="quality-map-tools" role="search" aria-label="Filtros del comparador">
            <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
            <label class="quality-search"><span class="sr-only">Buscar indicador</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar indicador por código o nombre…" autocomplete="off"></label>
            <label class="quality-select"><span>Revisión</span><select name="revision" onchange="this.form.submit()"><option value="">Todas</option>@foreach (['pendiente' => 'Pendiente', 'aprobada' => 'Aprobada', 'rechazada' => 'Rechazada'] as $value => $optionLabel)<option value="{{ $value }}" @selected($filters['review'] === $value)>{{ $optionLabel }}</option>@endforeach</select></label>
            <label class="quality-select"><span>Relación</span><select name="relacion" onchange="this.form.submit()"><option value="">Todas</option>@foreach (['directa' => 'Directa', 'parcial' => 'Parcial', 'contextual' => 'Contextual'] as $value => $optionLabel)<option value="{{ $value }}" @selected($filters['relation'] === $value)>{{ $optionLabel }}</option>@endforeach</select></label>
            <button class="quality-button" type="submit">Filtrar</button>
            <a class="quality-reset" href="{{ route('calidad.process-map.crosswalk', ['periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
        </form>

        @if ($rows->isEmpty())
            <div class="quality-empty quality-panel"><x-calidad.icon name="link" style="width:40px;height:40px" /><h2>Sin correspondencias</h2></div>
        @else
            <p class="quality-legend"><span class="quality-cell is-directa">D</span> Directa <span class="quality-cell is-parcial">P</span> Parcial <span class="quality-cell is-contextual">C</span> Contextual · borde punteado: pendiente de revisión · tachado: rechazada</p>
            <div class="quality-table-wrap quality-crosswalk-wrap">
                <table class="quality-table quality-crosswalk">
                    <thead>
                        <tr>
                            <th scope="col">Indicador</th>
                            @foreach ($columns as $column)<th scope="col" title="{{ $column['name'] }}"><span class="quality-col-marco">{{ Labels::marco($column['marco'])['short'] }}</span>{{ $column['code'] }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rowPage as $row)
                            <tr>
                                <th scope="row"><span class="quality-code">{{ $row['code'] }}</span> <a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a><small>{{ $row['marco'] === 'EXTRA' ? 'Propuesto, no oficial' : 'Origen: UNT' }}</small></th>
                                @foreach ($columns as $column)
                                    @php $cell = $row['cells'][$column['id']] ?? null; @endphp
                                    <td>
                                        @if ($cell)
                                            <a class="quality-cell is-{{ $cell['relation'] }} is-review-{{ $cell['review'] }}" href="{{ route('calidad.requirements.show', ['requisito' => $column['id'], 'periodo' => $period?->id_periodo]) }}" title="{{ Labels::relation($cell['relation']) }} · {{ Labels::review($cell['review'])[0] }} · {{ $cell['source'] }}">{{ strtoupper(substr($cell['relation'], 0, 1)) }}<span class="sr-only"> {{ Labels::relation($cell['relation']) }}, {{ Labels::review($cell['review'])[0] }}</span></a>
                                        @else
                                            <span class="quality-cell-empty" aria-label="Sin vínculo">·</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-list-pagination :page="$rowPage" label="Correspondencias" />
        @endif
    </div>
@endsection
