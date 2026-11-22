@extends('layouts.calidad')

@section('title', 'Brechas')
@section('page-label', 'Brechas')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Brechas</h1><p>Lo que todavía no sustenta a un requisito, lo que falta medir y los documentos oficiales que hay que cargar.</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        <section class="quality-kpis quality-kpis-static" aria-label="Resumen de brechas">
            <div class="is-warning"><span>{{ $requirementGaps->count() }}</span><strong>Requisitos con brecha</strong></div>
            <div class="is-warning"><span>{{ $indicatorGaps['unmeasured']->count() }}</span><strong>Indicadores UNT sin resultado</strong></div>
            <div class="is-danger"><span>{{ $indicatorGaps['formula_pending'] }}</span><strong>Fórmulas pendientes de ficha</strong></div>
            <div class="is-neutral"><span>{{ $indicatorGaps['without_target'] }}</span><strong>Indicadores sin meta validada</strong></div>
            <div class="is-danger"><span>{{ $pendientes->where('estado', '!=', 'resuelto')->count() }}</span><strong>Documentos oficiales por cargar</strong></div>
        </section>

        <section class="quality-panel" aria-labelledby="doc-title">
            <header class="quality-panel-heading"><div><h2 id="doc-title">Pendientes de validación (documentos oficiales)</h2><p>Hasta que se carguen, el sistema no completa ni asume criterios, indicadores, metas o fórmulas.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Elemento</th><th scope="col">Marco</th><th scope="col">Acción concreta</th><th scope="col">Documento requerido</th><th scope="col">Prioridad</th></tr></thead>
                    <tbody>
                        @forelse ($pendientes as $row)
                            <tr><th scope="row">{{ $row->elemento }}<small>{{ $row->codigo }}</small></th><td>{{ Labels::marco($row->marco ?? 'UNT')['label'] }}</td><td>{{ $row->accion }}</td><td>{{ $row->documento_requerido }}</td><td><span class="quality-status is-{{ $row->prioridad === 'Alta' ? 'danger' : 'warning' }}">{{ $row->prioridad }}</span></td></tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><h3>Sin pendientes registrados</h3><p>Ejecute php artisan module:migrate calidad para cargar la lista de validaciones.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="req-title">
            <header class="quality-panel-heading"><div><h2 id="req-title">Requisitos con brecha</h2><p>Sin indicador, sin medición o sin evidencia aprobada en {{ $period?->codigo ?? 'el periodo' }}.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Marco</th><th scope="col">Requisito</th><th scope="col">Brecha</th><th scope="col">Cobertura estimada (matriz)</th></tr></thead>
                    <tbody>
                        @forelse ($requirementGaps as $node)
                            <tr>
                                <td>{{ Labels::marco($node['marco'])['label'] }}</td>
                                <th scope="row"><span class="quality-code">{{ $node['code'] }}</span><a href="{{ route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]) }}">{{ $node['name'] }}</a></th>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])</td>
                                <td>{{ $node['estimated_coverage'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="quality-empty"><h3>Sin brechas de requisitos</h3><p>Todos los requisitos cargados tienen indicador, medición y evidencia, o aún no hay catálogo.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="ind-title">
            <header class="quality-panel-heading"><div><h2 id="ind-title">Indicadores UNT sin resultado</h2><p>No se muestran como cero: sin dato significa sin dato.</p></div></header>
            <div class="quality-compact-list quality-compact-columns">
                @forelse ($indicatorGaps['unmeasured'] as $row)
                    <article><div><strong><span class="quality-code">{{ $row['code'] }}</span> <a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a></strong><small>{{ $row['frequency'] }} · {{ Labels::calculation($row['calculation']) }}</small></div></article>
                @empty
                    <p class="quality-list-empty">Todos los indicadores UNT tienen resultado en este periodo.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
