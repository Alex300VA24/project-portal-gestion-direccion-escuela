@extends('layouts.calidad')

@section('title', 'Indicadores · '.\App\Modules\Calidad\Support\Labels::marco($marco)['label'])
@section('page-label', 'Indicadores')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $isExtra = $marco === 'EXTRA';
        $slug = Labels::marco($marco)['slug'];
        $kpis = [
            ['Indicadores', $rows->count(), 'neutral', 'indicator'],
            ['Con resultado', $rows->whereNotNull('value')->count(), 'success', 'check'],
            ['Sin resultado', $rows->whereNull('value')->count(), 'warning', 'clock'],
            ['Fórmula verificada', $rows->where('validation', 'verificado')->count(), 'success', 'formula'],
            ['Con meta', $rows->whereNotNull('target')->count(), 'neutral', 'target'],
        ];
    @endphp
    <div class="quality-page">
        <x-page-header title="Indicadores" :description="$isExtra ? 'Mediciones complementarias propuestas internamente.' : 'Resultado del periodo por indicador del compendio.'">
            <x-slot:actions>
                @include('modules.calidad.partials.period-form')
                @unless ($isExtra)
                    @include('modules.calidad.reports.link', ['reportFramework' => $slug])
                @endunless
            </x-slot:actions>
        </x-page-header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.indicators.framework', 'withExtras' => true])

        <div class="q-hint" role="note">
            <x-calidad.icon name="warning" />
            <span>{{ $isExtra ? 'Propuesto, no oficial.' : 'Fórmulas y metas pendientes de la ficha oficial.' }}</span>
            <x-calidad.detail :title="$isExtra ? 'Propuesto, no oficial' : 'Fórmulas y metas pendientes'" eyebrow="Indicadores" label="Más info">
                @if ($isExtra)
                    <p>No son indicadores oficiales de ICACIT ni de SINEACE. Cada medición lleva su ficha y la advertencia de la matriz. El umbral, la muestra y las rúbricas deben validarse localmente antes de usarla como evidencia. Una medición puede apoyar varios requisitos, pero no convierte un requisito en conforme.</p>
                @else
                    <p>El compendio muestra las fórmulas cortadas y solo cuatro metas. Se conserva el texto visible, nunca se completa. Un resultado calculado depende de la definición de sus variables; mientras esa ficha no esté validada, el dato se marca «sin validar».</p>
                @endif
            </x-calidad.detail>
        </div>

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

        <ul class="q-flow-icons" aria-label="Resumen de indicadores">
            @foreach ($kpis as [$kpiLabel, $count, $tone, $kpiIcon])
                <li><span class="q-tile is-{{ $tone }}"><x-calidad.icon :name="$kpiIcon" /></span><div><span>{{ $kpiLabel }}</span><b>{{ $count }}</b></div></li>
            @endforeach
        </ul>

        @if ($rows->isNotEmpty())
            @php
                $byState = $rows->groupBy('data_state')->map->count();
                $stateTones = ['validado' => 'success', 'sin_validar' => 'warning', 'observado' => 'warning', 'no_calculable' => 'danger', 'pendiente_definicion' => 'neutral', 'sin_datos' => 'neutral'];
                $stateSegs = collect($stateTones)
                    ->map(fn ($tone, $key) => [Labels::dataState($key)[0], (int) $byState->get($key, 0), $tone])
                    ->push(['Sin medición', $rows->whereNull('data_state')->count(), 'neutral'])
                    ->filter(fn ($segment) => $segment[1] > 0)
                    ->values()->all();
                $reached = $rows->where('target_state', 'meta_alcanzada')->count();
                $withTarget = $rows->whereNotNull('target')->count();
                $byProcess = $rows->whereNotNull('process_code')->groupBy('process_code')->map->count()->sortDesc()->take(6);
            @endphp
            <section class="q-charts" aria-label="Estadísticas de indicadores">
                <article class="q-chart-card">
                    <header><span class="q-tile"><x-calidad.icon name="check" /></span><h2>Estado del dato</h2>
                        <x-calidad.detail title="Estado del dato" eyebrow="Estadística" label="Detalle" compact><p>Un dato «sin validar» fue registrado pero aún no revisado por la persona responsable. Un resultado validado no equivale a cumplimiento del requisito.</p></x-calidad.detail></header>
                    <x-calidad.donut :segments="$stateSegs" caption="Indicadores" />
                </article>
                <article class="q-chart-card">
                    <header><span class="q-tile is-neutral"><x-calidad.icon name="formula" /></span><h2>Definición</h2></header>
                    <x-calidad.bars :items="[['Fórmula verificada', $rows->where('validation', 'verificado')->count(), 'success', $rows->count()], ['Con resultado', $rows->whereNotNull('value')->count(), 'info', $rows->count()], ['Con meta', $withTarget, 'warning', $rows->count()], ['Meta lograda', $reached, 'success', $rows->count()]]" />
                </article>
                @if ($byProcess->isNotEmpty())
                    <article class="q-chart-card">
                        <header><span class="q-tile"><x-calidad.icon name="process" /></span><h2>Por proceso</h2></header>
                        <x-calidad.bars :items="$byProcess->map(fn ($n, $code) => [$code, $n, 'info'])->values()->all()" />
                    </article>
                @endif
            </section>
        @endif

        <section class="quality-indicator-panel" id="listado-indicadores">
            <form method="GET" class="quality-filter-form" role="search" aria-label="Filtros de indicadores">
                <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
                <label class="quality-search"><span class="sr-only">Buscar indicador</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] ?? '' }}" type="search" placeholder="Buscar por código, nombre o proceso…" autocomplete="off"></label>
                @unless ($isExtra)
                    <label class="quality-select"><span>Proceso</span><select name="proceso" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($options['procesos'] as $code => $name)<option value="{{ $code }}" @selected(($filters['proceso'] ?? '') === $code)>{{ $code }} · {{ \Illuminate\Support\Str::limit($name, 28) }}</option>@endforeach</select></label>
                    <label class="quality-select"><span>Frecuencia</span><select name="frecuencia" onchange="this.form.submit()"><option value="">Todas</option>@foreach ($options['frecuencias'] as $frequency)<option value="{{ $frequency }}" @selected(($filters['frecuencia'] ?? '') === $frequency)>{{ $frequency }}</option>@endforeach</select></label>
                @endunless
                <label class="quality-select"><span>Fórmula</span><select name="formula" onchange="this.form.submit()"><option value="">Todas</option><option value="verificada" @selected(($filters['formula'] ?? '') === 'verificada')>Verificada</option><option value="pendiente" @selected(($filters['formula'] ?? '') === 'pendiente')>Pendiente de validación</option></select></label>
                <label class="quality-select"><span>Dato</span><select name="dato" onchange="this.form.submit()"><option value="">Todos</option><option value="con_dato" @selected(($filters['dato'] ?? '') === 'con_dato')>Con resultado</option><option value="sin_dato" @selected(($filters['dato'] ?? '') === 'sin_dato')>Sin resultado</option></select></label>
                <label class="quality-select"><span>Meta</span><select name="meta" onchange="this.form.submit()"><option value="">Todas</option><option value="con_meta" @selected(($filters['meta'] ?? '') === 'con_meta')>Con meta</option><option value="sin_meta" @selected(($filters['meta'] ?? '') === 'sin_meta')>Sin meta validada</option></select></label>
                <label class="quality-select"><span>Estado del dato</span><select name="estado_dato" onchange="this.form.submit()"><option value="">Todos</option>@foreach (['sin_validar', 'validado', 'observado', 'sin_datos', 'no_calculable'] as $state)<option value="{{ $state }}" @selected(($filters['estado_dato'] ?? '') === $state)>{{ Labels::dataState($state)[0] }}</option>@endforeach</select></label>
                <label class="quality-select"><span>Cohorte</span><select name="cohorte" onchange="this.form.submit()"><option value="">Todos</option><option value="si" @selected(($filters['cohorte'] ?? '') === 'si')>Se mide por cohorte</option></select></label>
                <div class="quality-filter-actions">
                    <button class="quality-button" type="submit">Filtrar</button>
                    <a class="quality-reset" href="{{ route('calidad.indicators.framework', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
                </div>
            </form>

            @if ($rows->isEmpty())
                <div class="quality-empty"><x-calidad.icon name="indicator" style="width:40px;height:40px" /><h2>No hay indicadores para mostrar</h2><p>{{ $total === 0 ? 'Ejecute php artisan module:migrate calidad para cargar el catálogo.' : 'Ningún indicador coincide con los filtros.' }}</p></div>
            @else
                <div class="q-cards">
                    @foreach ($indicatorPage as $row)
                        @php
                            $url = route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]);
                            $dataTone = Labels::dataState($row['data_state'])[1];
                            $targetPair = Labels::target($row['target_state']);
                        @endphp
                        <article class="q-card">
                            <div class="q-card-head">
                                <span class="q-tile is-{{ in_array($dataTone, ['success', 'warning', 'danger']) ? $dataTone : 'neutral' }}"><x-calidad.icon :name="$row['value'] === null ? 'clock' : 'indicator'" /></span>
                                <div><span class="quality-code">{{ $row['code'] }}</span><h3><a href="{{ $url }}">{{ $row['name'] }}</a></h3></div>
                            </div>
                            <div class="q-big">
                                @if ($row['value'] === null)<small>Sin resultado en el periodo</small>@else<b>{{ number_format($row['value'], 2) }}</b><small>{{ $row['unit'] }}</small>@endif
                            </div>
                            <div class="quality-node-states">
                                @include('modules.calidad.partials.status', ['pair' => Labels::dataState($row['data_state'])])
                                @if ($row['target'] !== null)@include('modules.calidad.partials.status', ['pair' => $targetPair])@endif
                            </div>
                            <div class="q-card-foot">
                                <a href="{{ $url }}">Abrir<x-calidad.icon name="chevron" /></a>
                                <x-calidad.detail :title="$row['name']" :eyebrow="$row['code']" label="Ver ficha" compact>
                                    <dl>
                                        <div><dt>Proceso</dt><dd>{{ $row['process_code'] ? $row['process_code'].' · '.$row['process_name'] : 'Origen: '.($isExtra ? 'propuesta interna' : 'UNT') }}</dd></div>
                                        <div><dt>Resultado</dt><dd>@if ($row['value'] === null)Sin resultado @else{{ number_format($row['value'], 2) }} {{ $row['unit'] }}@if ($row['cohort']) · Cohorte {{ $row['cohort'] }}@endif · {{ $row['measurements'] }} medición(es)@endif</dd></div>
                                        <div><dt>Meta</dt><dd>@if ($row['target'] === null)Sin meta validada @else{{ $row['target_operator'] }} {{ number_format($row['target'], 0) }} {{ $row['unit'] }} · {{ $targetPair[0] }}@endif</dd></div>
                                        <div><dt>Estado del dato</dt><dd>{{ Labels::dataState($row['data_state'])[0] }}</dd></div>
                                        <div><dt>Definición</dt><dd>{{ Labels::verification($row['validation'])[0] }} · {{ Labels::calculation($row['calculation']) }}</dd></div>
                                        <div><dt>Frecuencia</dt><dd>{{ $row['frequency'] ?? 'Por definir' }}</dd></div>
                                    </dl>
                                </x-calidad.detail>
                            </div>
                        </article>
                    @endforeach
                </div>
                <x-list-pagination :page="$indicatorPage" label="Indicadores" anchor="listado-indicadores" />
            @endif
        </section>
    </div>
@endsection
