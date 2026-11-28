@extends('layouts.calidad')

@section('title', 'Brechas')
@section('page-label', 'Brechas')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <x-page-header title="Brechas" description="Lo que falta para sustentar cada requisito.">
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <section class="quality-kpis quality-kpis-static" aria-label="Resumen de brechas">
            <div class="is-warning"><span>{{ $requirementGaps->count() }}</span><strong>Requisitos con brecha</strong></div>
            <div class="is-warning"><span>{{ $indicatorGaps['unmeasured']->count() }}</span><strong>Indicadores UNT sin resultado</strong></div>
            <div class="is-danger"><span>{{ $indicatorGaps['formula_pending'] }}</span><strong>Fórmulas pendientes de ficha</strong></div>
            <div class="is-neutral"><span>{{ $indicatorGaps['without_target'] }}</span><strong>Indicadores sin meta validada</strong></div>
            <div class="is-danger"><span>{{ $pendientes->where('estado', '!=', 'resuelto')->count() }}</span><strong>Documentos oficiales por cargar</strong></div>
        </section>

        @php
            $pendingDocs = $pendientes->where('estado', '!=', 'resuelto')->count();
            $gapByState = $requirementGaps->groupBy('state')->map->count();
            $gapSegs = $gapByState->map(fn ($n, $k) => [Labels::nodeState($k)[0], $n, Labels::nodeState($k)[1]])->values()->all();
            $byMarco = $requirementGaps->groupBy('marco')->map->count();
        @endphp
        <section class="q-charts" aria-label="Estadísticas de brechas">
            <article class="q-chart-card">
                <header><span class="q-tile is-warning"><x-calidad.icon name="gap" /></span><h2>Brechas por estado</h2></header>
                <x-calidad.donut :segments="$gapSegs" :center="$requirementGaps->count()" caption="Requisitos" />
            </article>
            <article class="q-chart-card">
                <header><span class="q-tile"><x-calidad.icon name="award" /></span><h2>Por marco</h2></header>
                <x-calidad.bars :items="$byMarco->map(fn ($n, $k) => [Labels::marco($k)['label'], $n, 'warning'])->values()->all()" />
            </article>
            <article class="q-chart-card">
                <header><span class="q-tile is-danger"><x-calidad.icon name="formula" /></span><h2>Indicadores</h2></header>
                <x-calidad.bars :items="[['Sin resultado', $indicatorGaps['unmeasured']->count(), 'warning'], ['Fórmula pendiente', $indicatorGaps['formula_pending'], 'danger'], ['Sin meta', $indicatorGaps['without_target'], 'neutral'], ['Docs por cargar', $pendingDocs, 'danger']]" />
            </article>
        </section>

        <section class="quality-panel" aria-labelledby="doc-title">
            <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-danger"><x-calidad.icon name="document" /></span><h2 id="doc-title">Documentos por cargar</h2><x-calidad.detail title="Pendientes de validación" eyebrow="Documentos oficiales" label="Ayuda" compact><p>Hasta que se carguen, el sistema no completa ni asume criterios, indicadores, metas o fórmulas.</p></x-calidad.detail></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Elemento</th><th scope="col">Marco</th><th scope="col">Prioridad</th><th scope="col"><span class="sr-only">Detalle</span></th></tr></thead>
                    <tbody>
                        @forelse ($pendientes as $row)
                            <tr><th scope="row">{{ $row->elemento }}<small>{{ $row->codigo }}</small></th><td>{{ Labels::marco($row->marco ?? 'UNT')['label'] }}</td><td><span class="quality-status is-{{ $row->prioridad === 'Alta' ? 'danger' : 'warning' }}">{{ $row->prioridad }}</span></td><td><x-calidad.detail :title="$row->elemento" :eyebrow="$row->codigo" label="Detalle" compact><dl><div><dt>Acción</dt><dd>{{ $row->accion }}</dd></div><div><dt>Documento requerido</dt><dd>{{ $row->documento_requerido }}</dd></div></dl></x-calidad.detail></td></tr>
                        @empty
                            <tr><td colspan="4"><div class="quality-empty"><x-calidad.icon name="check" style="width:40px;height:40px" /><h3>Sin pendientes</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="req-title">
            <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-warning"><x-calidad.icon name="gap" /></span><h2 id="req-title">Requisitos con brecha</h2><x-calidad.detail title="Requisitos con brecha" eyebrow="Periodo" label="Ayuda" compact><p>Sin indicador, sin medición o sin evidencia aprobada en {{ $period?->codigo ?? 'el periodo' }}.</p></x-calidad.detail></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Marco</th><th scope="col">Requisito</th><th scope="col">Brecha</th><th scope="col">Cobertura</th></tr></thead>
                    <tbody>
                        @forelse ($requirementPage as $node)
                            <tr>
                                <td>{{ Labels::marco($node['marco'])['label'] }}</td>
                                <th scope="row"><span class="quality-code">{{ $node['code'] }}</span><a href="{{ route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]) }}">{{ $node['name'] }}</a></th>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])</td>
                                <td>{{ $node['estimated_coverage'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="quality-empty"><x-calidad.icon name="check" style="width:40px;height:40px" /><h3>Sin brechas</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-list-pagination :page="$requirementPage" label="Requisitos con brecha" anchor="req-title" />
        </section>

        <section class="quality-panel" aria-labelledby="ind-title">
            <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-warning"><x-calidad.icon name="clock" /></span><h2 id="ind-title">Indicadores sin resultado</h2><x-calidad.detail title="Sin resultado" eyebrow="Indicadores UNT" label="Ayuda" compact><p>No se muestran como cero: sin dato significa sin dato.</p></x-calidad.detail></div></header>
            <div class="quality-compact-list quality-compact-columns">
                @forelse ($unmeasuredPage as $row)
                    <article><div><strong><span class="quality-code">{{ $row['code'] }}</span> <a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a></strong><small>{{ $row['frequency'] }}</small></div></article>
                @empty
                    <p class="quality-list-empty">Todos los indicadores UNT tienen resultado en este periodo.</p>
                @endforelse
            </div>
            <x-list-pagination :page="$unmeasuredPage" label="Indicadores sin resultado" anchor="ind-title" />
        </section>
    </div>
@endsection
