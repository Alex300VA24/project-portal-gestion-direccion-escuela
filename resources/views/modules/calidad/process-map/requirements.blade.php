@extends('layouts.calidad')

@section('title', 'Mapa de alineamiento · '.\App\Modules\Calidad\Support\Labels::marco($marco)['label'])
@section('page-label', 'Mapa de procesos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $label = Labels::marco($marco)['label'];
        $steps = [
            ['Requisitos cargados', $stats['total']],
            ['Con indicador vinculado', $stats['with_indicator']],
            ['Con medición en el periodo', $stats['with_measurement']],
            ['Con evidencia aprobada', $stats['with_evidence']],
            ['Evaluados por personas', $stats['evaluated']],
        ];
    @endphp
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Mapa de procesos</h1><p>Mapa de alineamiento para acreditación {{ $label }}: requisitos, indicadores, evidencias, evaluación y mejora continua.</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.process-map.show'])

        <div class="quality-notice is-warning" role="note">
            <strong>Mapa de alineamiento, no mapa institucional.</strong>
            <span>Muestra cómo los requisitos de {{ $label }} se apoyan en indicadores, evidencias y evaluaciones del programa. No describe los procesos oficiales de la UNT y no declara cumplimiento: cada estado sale de vínculos aprobados y de evaluación humana.</span>
        </div>

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

        @if ($marco === 'SINEACE')
            <div class="quality-notice is-danger" role="status">
                <strong>Faltan los criterios, evidencias e indicadores oficiales 2026.</strong>
                <span>Solo están cargados los estándares como resumen. No se muestran criterios ni fichas inventadas; cada estándar indica «Pendiente de carga» hasta contar con el anexo oficial.</span>
            </div>
        @endif

        <ol class="quality-flow" aria-label="Flujo de autoevaluación">
            @foreach ($steps as [$stepLabel, $count])
                <li><b>{{ $count }}</b><span>{{ $stepLabel }}</span></li>
            @endforeach
        </ol>

        <form method="GET" class="quality-map-tools" role="search" aria-label="Filtros del mapa">
            <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
            <label class="quality-search"><span class="sr-only">Buscar requisito</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar por código o nombre…" autocomplete="off"></label>
            <label class="quality-select"><span>Estado</span><select name="estado" onchange="this.form.submit()"><option value="">Todos</option>@foreach (Labels::nodeStateOptions() as $value => $optionLabel)<option value="{{ $value }}" @selected($filters['estado'] === $value)>{{ $optionLabel }}</option>@endforeach</select></label>
            <button class="quality-button" type="submit">Buscar</button>
            <a class="quality-reset" href="{{ route('calidad.process-map.show', ['marco' => Labels::marco($marco)['slug'], 'periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
            <a class="quality-reset" href="{{ route('calidad.process-map.crosswalk', ['periodo' => $period?->id_periodo]) }}">Comparador transversal</a>
        </form>

        <div class="quality-map-sections">
            @forelse ($tree as $root)
                <section class="quality-process-group">
                    <header><div><h2>{{ $root['code'] }} · {{ $root['name'] }}</h2></div><p>{{ $root['children']->count() }} elementos hijos</p></header>
                    <div class="quality-node-grid">
                        @include('modules.calidad.partials.node-card', ['node' => $root])
                        @foreach ($root['children'] as $child)
                            @include('modules.calidad.partials.node-card', ['node' => $child])
                        @endforeach
                    </div>
                    @if ($marco === 'SINEACE')<p class="quality-pending-row">Criterios oficiales de este estándar: <strong>pendiente de carga</strong> (anexo técnico 2026).</p>@endif
                </section>
            @empty
                <div class="quality-empty quality-panel"><h2>No hay requisitos para mostrar</h2><p>@if ($filters['q'] || $filters['estado'])Ningún requisito coincide con los filtros.@else Ejecute <code>php artisan module:migrate calidad</code> para cargar el catálogo preliminar.@endif</p></div>
            @endforelse
        </div>

        @if ($pendientes->isNotEmpty())
            <section class="quality-panel" aria-labelledby="pend-title">
                <header class="quality-panel-heading"><div><h2 id="pend-title">Pendientes de validación de {{ $label }}</h2><p>Documentos oficiales que hay que cargar antes de tratar este catálogo como completo.</p></div></header>
                <div class="quality-table-wrap"><table class="quality-table"><thead><tr><th scope="col">Elemento</th><th scope="col">Documento requerido</th><th scope="col">Prioridad</th></tr></thead><tbody>
                    @foreach ($pendientes as $pendiente)<tr><th scope="row">{{ $pendiente->elemento }}<small>{{ $pendiente->codigo }}</small></th><td>{{ $pendiente->documento_requerido }}</td><td>{{ $pendiente->prioridad }}</td></tr>@endforeach
                </tbody></table></div>
            </section>
        @endif
    </div>
@endsection
