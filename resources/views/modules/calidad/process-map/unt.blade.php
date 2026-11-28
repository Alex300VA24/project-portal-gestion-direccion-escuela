@extends('layouts.calidad')

@section('title', 'Mapa de procesos · Calidad UNT')
@section('page-label', 'Mapa de procesos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $roots = $processes->whereNull('parent_id')->values();
        $byParent = $processes->groupBy(fn (array $row): int => (int) ($row['parent_id'] ?? 0));
        $groups = $roots->filter(fn (array $root): bool => $byParent->has($root['id']))->map(fn (array $root): array => ['title' => $root['name'], 'items' => $byParent->get($root['id'])->values()]);
        $flat = $roots->reject(fn (array $root): bool => $byParent->has($root['id']))->values();
        if ($flat->isNotEmpty()) { $groups = $groups->push(['title' => 'Procesos con indicadores del Director de Escuela', 'items' => $flat]); }
    @endphp
    <div class="quality-page">
        <x-page-header title="Mapa de procesos" description="Procesos de Calidad UNT con sus indicadores, documentos y responsables.">
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.process-map.show'])

        <div class="q-hint is-info" role="note">
            <x-calidad.icon name="info" /><span>Mapa institucional del compendio de la Dirección de Escuela.</span>
            <x-calidad.detail title="Sobre este mapa" eyebrow="Mapa institucional" label="Más info">
                <p>Los procesos salen del compendio del Directorado de Escuela. La clasificación en estratégicos, misionales y de soporte no está confirmada en el documento y no se muestra.</p>
                <p>Para ver cómo se alinea con ICACIT y SINEACE use el <a href="{{ route('calidad.process-map.crosswalk') }}">comparador de correspondencias</a>.</p>
                @if ($processes->contains(fn (array $row): bool => $row['verification'] !== 'verificado'))
                    <div class="q-hint"><x-calidad.icon name="warning" /><span>Nombres y códigos por confirmar: el PDF corta la columna «Proceso / Macroproceso»; se completaron desde el prefijo de cada indicador y los encabezados del compendio. Confírmelos con el mapa institucional vigente.</span></div>
                @endif
            </x-calidad.detail>
        </div>

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

        @include('modules.calidad.partials.accreditation-roadmap')

        <form method="GET" class="quality-map-tools" role="search" aria-label="Filtros del mapa">
            <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
            <label class="quality-search"><span class="sr-only">Buscar proceso</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar por código, nombre o responsable…" autocomplete="off"></label>
            <label class="quality-select"><span>Estado</span><select name="estado" onchange="this.form.submit()"><option value="">Todos</option>@foreach (Labels::nodeStateOptions(true) as $value => $label)<option value="{{ $value }}" @selected($filters['estado'] === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="quality-select"><span>Responsable</span><select name="responsable" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($responsibles as $responsible)<option value="{{ $responsible }}" @selected($filters['responsable'] === $responsible)>{{ $responsible }}</option>@endforeach</select></label>
            <button class="quality-button" type="submit">Buscar</button>
            <a class="quality-reset" href="{{ route('calidad.process-map.show', ['marco' => 'unt', 'periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
        </form>

        <div class="quality-map-sections">
            @forelse ($groups as $group)
                <section class="quality-process-group">
                    <header><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="layers" /></span><h2>{{ $group['title'] }}</h2></div><p>{{ $group['items']->count() }} procesos · {{ $group['items']->sum('indicators') }} indicadores</p></header>
                    <div class="q-cards">
                        @foreach ($group['items'] as $process)
                            @php
                                $url = route('calidad.process-map.process', ['proceso' => $process['id'], 'periodo' => $period?->id_periodo]);
                                $tone = Labels::nodeState($process['state'])[1];
                            @endphp
                            <article class="q-card">
                                <div class="q-card-head">
                                    <span class="q-tile is-{{ $tone === 'success' ? 'success' : ($tone === 'warning' ? 'warning' : 'neutral') }}"><x-calidad.icon name="process" /></span>
                                    <div><span class="quality-code">{{ $process['code'] }}</span><h3><a href="{{ $url }}">{{ $process['name'] }}</a></h3></div>
                                </div>
                                @include('modules.calidad.partials.status', ['pair' => Labels::nodeState($process['state'])])
                                <div class="q-stats">
                                    @include('modules.calidad.partials.stat', ['icon' => 'indicator', 'value' => $process['measured'].'/'.$process['indicators'], 'label' => 'Medidos', 'tone' => $process['measured'] > 0 ? 'success' : 'warning'])
                                    @include('modules.calidad.partials.stat', ['icon' => 'document', 'value' => $process['procedures'] + $process['formats'], 'label' => 'Documentos'])
                                    @include('modules.calidad.partials.stat', ['icon' => 'link', 'value' => $process['links'], 'label' => 'Requisitos'])
                                </div>
                                <div class="quality-node-documents">
                                    <strong>Documentos del proceso</strong>
                                    @if ($process['document_preview']->isNotEmpty())
                                        <ul>
                                            @foreach ($process['document_preview'] as $document)
                                                <li><x-calidad.icon name="document" /><span><span class="quality-code">{{ $document['code'] }}</span> {{ $document['name'] }}</span></li>
                                            @endforeach
                                        </ul>
                                        @if ($process['document_more'] > 0)<small>+{{ $process['document_more'] }} documentos al abrir el proceso</small>@endif
                                    @else
                                        <p>Sin documentos asociados. Registrar o validar la fuente.</p>
                                    @endif
                                </div>
                                <div class="q-card-foot">
                                    <a href="{{ $url }}">Abrir<x-calidad.icon name="chevron" /></a>
                                    <x-calidad.detail :title="$process['name']" :eyebrow="$process['code']" label="Ver ficha" compact>
                                        <dl>
                                            <div><dt>Responsable</dt><dd>{{ $process['responsible'] }}</dd></div>
                                            <div><dt>Indicadores</dt><dd>{{ $process['measured'] }} de {{ $process['indicators'] }} con resultado</dd></div>
                                            <div><dt>Procedimientos</dt><dd>{{ $process['procedures'] }}</dd></div>
                                            <div><dt>Formatos</dt><dd>{{ $process['formats'] }}</dd></div>
                                            <div><dt>Vínculos a requisitos</dt><dd>{{ $process['links'] }}</dd></div>
                                        </dl>
                                        @if ($process['verification'] !== 'verificado')<div class="q-hint"><x-calidad.icon name="warning" /><span>Nombre y código por confirmar con el mapa institucional vigente.</span></div>@endif
                                    </x-calidad.detail>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="quality-empty quality-panel"><h2>No hay procesos para mostrar</h2><p>@if ($filters['q'] || $filters['estado'] || $filters['responsable'])Ningún proceso coincide con los filtros.@else Ejecute <code>php artisan module:migrate calidad</code> para cargar los procesos del compendio.@endif</p></div>
            @endforelse
        </div>

        @include('modules.calidad.partials.source-register')
    </div>
@endsection
