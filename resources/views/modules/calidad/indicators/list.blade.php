@extends('layouts.calidad')

@section('title', 'Indicadores · '.\App\Modules\Calidad\Support\Labels::marco($marco)['label'])
@section('page-label', 'Indicadores')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $isExtra = $marco === 'EXTRA';
        $slug = Labels::marco($marco)['slug'];
        $kpis = [
            ['Indicadores', $total, 'neutral'],
            ['Con resultado', $rows->whereNotNull('value')->count(), 'success'],
            ['Sin resultado', $rows->whereNull('value')->count(), 'warning'],
            ['Fórmula verificada', $rows->where('validation', 'verificado')->count(), 'success'],
            ['Con meta definida', $rows->whereNotNull('target')->count(), 'neutral'],
        ];
    @endphp
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Indicadores</h1><p>{{ $isExtra ? 'Mediciones complementarias propuestas internamente. No son indicadores oficiales de ICACIT ni de SINEACE.' : 'Indicadores institucionales del compendio de la Dirección de Escuela, con el resultado del periodo seleccionado.' }}</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        @include('modules.calidad.partials.frame-tabs', ['route' => 'calidad.indicators.framework', 'withExtras' => true])

        @if ($isExtra)
            <div class="quality-notice is-warning" role="note"><strong>Propuesto, no oficial.</strong><span>Cada medición lleva su ficha y la advertencia de la matriz. El umbral, la muestra y las rúbricas deben validarse localmente antes de usarla como evidencia. Una medición puede apoyar varios requisitos, pero no convierte un requisito en conforme.</span></div>
        @else
            <div class="quality-notice is-warning" role="note"><strong>Fórmulas y metas pendientes de la ficha oficial.</strong><span>El compendio muestra las fórmulas cortadas y solo cuatro metas. Se conserva el texto visible, nunca se completa. Un resultado calculado depende de la definición de sus variables; mientras esa ficha no esté validada, el dato se marca «sin validar».</span></div>
        @endif

        @include('modules.calidad.partials.catalog-status', ['info' => $frameworkInfo])

        <section class="quality-kpis quality-kpis-static" aria-label="Resumen de indicadores">
            @foreach ($kpis as [$kpiLabel, $count, $tone])<div class="is-{{ $tone }}"><span>{{ $count }}</span><strong>{{ $kpiLabel }}</strong></div>@endforeach
        </section>

        <section class="quality-indicator-panel">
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
                <button class="quality-button" type="submit">Filtrar</button>
                <a class="quality-reset" href="{{ route('calidad.indicators.framework', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
            </form>

            <div class="quality-table-wrap">
                <table class="quality-table quality-indicator-list">
                    <caption class="sr-only">Indicadores de {{ Labels::marco($marco)['label'] }}</caption>
                    <thead><tr><th scope="col">Indicador</th><th scope="col">Resultado</th><th scope="col">Meta</th><th scope="col">Estado del dato</th><th scope="col">Definición</th><th scope="col">Frecuencia</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <th scope="row">
                                    <span class="quality-code">{{ $row['code'] }}</span>
                                    <a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a>
                                    <small>@if ($row['process_code']){{ $row['process_code'] }} · {{ $row['process_name'] }}@else Origen: {{ $isExtra ? 'propuesta interna' : 'UNT' }}@endif</small>
                                </th>
                                <td>
                                    @if ($row['value'] === null)<span class="quality-muted">Sin resultado</span>@else<strong>{{ number_format($row['value'], 2) }}</strong> {{ $row['unit'] }}<small>{{ $row['cohort'] ? 'Cohorte '.$row['cohort'].' · ' : '' }}{{ $row['measurements'] }} medición(es)</small>@endif
                                </td>
                                <td>
                                    @if ($row['target'] === null)<span class="quality-muted">Sin meta validada</span>@else{{ $row['target_operator'] }} {{ number_format($row['target'], 0) }} {{ $row['unit'] }}@endif
                                    @include('modules.calidad.partials.status', ['pair' => Labels::target($row['target_state'])])
                                </td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::dataState($row['data_state'])])</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::verification($row['validation'])])<small>{{ Labels::calculation($row['calculation']) }}</small></td>
                                <td>{{ $row['frequency'] ?? 'Por definir' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="quality-empty"><h2>No hay indicadores para mostrar</h2><p>{{ $total === 0 ? 'Ejecute php artisan module:migrate calidad para cargar el catálogo.' : 'Ningún indicador coincide con los filtros.' }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
