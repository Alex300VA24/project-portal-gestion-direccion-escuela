@extends('layouts.calidad')

@section('title', 'Mapa de alineamiento · '.\App\Modules\Calidad\Support\Labels::marco($marco)['label'])
@section('page-label', 'Mapa de procesos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $label = Labels::marco($marco)['label'];
        $steps = [
            ['Requisitos', $stats['total'], 'layers'],
            ['Con indicador', $stats['with_indicator'], 'link'],
            ['Medidos', $stats['with_measurement'], 'indicator'],
            ['Con evidencia', $stats['with_evidence'], 'evidence'],
            ['Evaluados', $stats['evaluated'], 'check'],
        ];
    @endphp
    <div class="quality-page">
        <x-page-header title="Mapa de procesos" :description="'Requisitos de '.$label.' y su avance, de indicador a evaluación.'">
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.process-map.show'])

        <div class="q-hint" role="note">
            <x-calidad.icon name="warning" /><span>Alineamiento, no cumplimiento ni mapa oficial UNT.</span>
            <x-calidad.detail title="Mapa de alineamiento" :eyebrow="$label" label="Más info">
                <p>Muestra cómo los requisitos de {{ $label }} se apoyan en indicadores, evidencias y evaluaciones del programa. No describe los procesos oficiales de la UNT y no declara cumplimiento: cada estado sale de vínculos aprobados y de evaluación humana.</p>
            </x-calidad.detail>
        </div>

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

        @include('modules.calidad.partials.accreditation-roadmap')

        @if ($marco === 'SINEACE')
            <div class="q-hint" role="status">
                <x-calidad.icon name="gap" /><span>Faltan criterios, evidencias e indicadores oficiales 2026.</span>
                <x-calidad.detail title="Datos oficiales pendientes" eyebrow="SINEACE" label="Más info"><p>Solo están cargados los estándares como resumen. No se muestran criterios ni fichas inventadas; cada estándar indica «Pendiente de carga» hasta contar con el anexo oficial.</p></x-calidad.detail>
            </div>
        @endif

        <ol class="q-flow-icons" aria-label="Flujo de autoevaluación">
            @foreach ($steps as [$stepLabel, $count, $stepIcon])
                <li><span class="q-tile"><x-calidad.icon :name="$stepIcon" /></span><div><span>{{ $stepLabel }}</span><b>{{ $count }}</b></div></li>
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

        <div class="quality-map-sections" id="listado-mapa">
            @forelse ($tree as $root)
                <section class="quality-process-group">
                    <header><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="layers" /></span><h2>{{ $root['code'] }} · {{ $root['name'] }}</h2></div><p>{{ $root['children']->count() }} elementos</p></header>
                    <div class="q-cards">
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
        <x-list-pagination :page="$tree" label="Mapa de alineamiento" anchor="listado-mapa" />

        @if ($pendientes->isNotEmpty())
            <section class="quality-panel" aria-labelledby="pend-title">
                <header class="quality-panel-heading"><div><h2 id="pend-title">Pendientes de validación de {{ $label }}</h2><p>Documentos oficiales que hay que cargar antes de tratar este catálogo como completo.</p></div></header>
                <div class="quality-table-wrap"><table class="quality-table"><thead><tr><th scope="col">Elemento</th><th scope="col">Documento requerido</th><th scope="col">Prioridad</th></tr></thead><tbody>
                    @foreach ($pendientes as $pendiente)<tr><th scope="row">{{ $pendiente->elemento }}<small>{{ $pendiente->codigo }}</small></th><td>{{ $pendiente->documento_requerido }}</td><td>{{ $pendiente->prioridad }}</td></tr>@endforeach
                </tbody></table></div>
            </section>
        @endif

        @include('modules.calidad.partials.source-register')
    </div>
@endsection
