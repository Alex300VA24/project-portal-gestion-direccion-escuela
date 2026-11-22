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
        <header class="quality-page-heading">
            <div><h1>Mapa de procesos</h1><p>Mapa institucional de Calidad UNT: procesos, procedimientos, formatos, responsables e indicadores relacionados.</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.process-map.show'])

        <div class="quality-notice is-info" role="note">
            <strong>Mapa institucional.</strong>
            <span>Los procesos salen del compendio del Directorado de Escuela. La clasificación en estratégicos, misionales y de soporte no está confirmada en el documento y no se muestra. Para ver cómo se alinea con ICACIT y SINEACE use el <a href="{{ route('calidad.process-map.crosswalk') }}">comparador de correspondencias</a>.</span>
        </div>

        @if ($processes->contains(fn (array $row): bool => $row['verification'] !== 'verificado'))
            <div class="quality-notice is-warning" role="status">
                <strong>Nombres y códigos por confirmar.</strong>
                <span>El PDF corta la columna «Proceso / Macroproceso». Los nombres y códigos se completaron desde el prefijo de cada indicador y los encabezados del compendio; confírmelos con el mapa institucional vigente.</span>
            </div>
        @endif

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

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
                    <header><div><h2>{{ $group['title'] }}</h2></div><p>{{ $group['items']->count() }} procesos · {{ $group['items']->sum('indicators') }} indicadores</p></header>
                    <div class="quality-process-grid">
                        @foreach ($group['items'] as $process)
                            <article class="quality-process-card">
                                <div><span class="quality-code">{{ $process['code'] }}</span>@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($process['state'])])</div>
                                <h3><a href="{{ route('calidad.process-map.process', ['proceso' => $process['id'], 'periodo' => $period?->id_periodo]) }}">{{ $process['name'] }}</a></h3>
                                @if ($process['verification'] !== 'verificado')<p class="quality-small-note">Nombre y código por confirmar</p>@endif
                                <dl>
                                    <div><dt>Responsable</dt><dd>{{ $process['responsible'] }}</dd></div>
                                    <div><dt>Indicadores</dt><dd>{{ $process['measured'] }}/{{ $process['indicators'] }} medidos</dd></div>
                                    <div><dt>Documentos</dt><dd>{{ $process['procedures'] }} proced. · {{ $process['formats'] }} formatos</dd></div>
                                    <div><dt>Requisitos</dt><dd>{{ $process['links'] }} vínculos</dd></div>
                                </dl>
                                <a href="{{ route('calidad.process-map.process', ['proceso' => $process['id'], 'periodo' => $period?->id_periodo]) }}">Ver detalle<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="quality-empty quality-panel"><h2>No hay procesos para mostrar</h2><p>@if ($filters['q'] || $filters['estado'] || $filters['responsable'])Ningún proceso coincide con los filtros.@else Ejecute <code>php artisan module:migrate calidad</code> para cargar los procesos del compendio.@endif</p></div>
            @endforelse
        </div>
    </div>
@endsection
