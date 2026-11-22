@extends('layouts.calidad')

@section('title', 'Inicio')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <header class="quality-page-heading">
            <div>
                <h1>Sistema de Gestión de Calidad y Acreditación — Ingeniería Informática UNT</h1>
                <p>Centraliza los indicadores de calidad, la autoevaluación, la gestión de evidencias y la mejora continua de la Escuela Profesional de Ingeniería Informática, con tres marcos independientes: Calidad UNT, ICACIT y SINEACE.</p>
            </div>
            @include('modules.calidad.partials.period-form')
        </header>

        <div class="quality-notice is-info" role="note">
            <strong>El avance documental no es acreditación.</strong>
            <span>Las cifras de esta pantalla miden cobertura de catálogo, evidencias y evaluaciones registradas en este sistema. La acreditación la otorgan ICACIT y SINEACE; aquí nunca se declara ni se calcula como porcentaje.</span>
        </div>

        @if ($databaseReady && $period === null)
            <div class="quality-notice is-warning" role="status">
                <strong>No hay periodos académicos registrados.</strong>
                <span>Las mediciones y evaluaciones se guardan por periodo. Registre uno en <code>core.periodo_academico</code> para empezar a cargar resultados.</span>
            </div>
        @endif

        <section class="quality-frame-cards" aria-label="Resumen por marco">
            @php $untInfo = $catalog->get('UNT'); $icacitInfo = $catalog->get('ICACIT'); $sineaceInfo = $catalog->get('SINEACE'); @endphp

            <article class="quality-frame-card">
                <header><h2>Calidad UNT</h2>@include('modules.calidad.partials.status', ['pair' => Labels::verification($untInfo['verificacion'] ?? null)])</header>
                <p class="quality-frame-lead"><b>{{ $unt['total'] }}</b> de {{ $unt['expected'] }} indicadores del compendio disponibles</p>
                <dl>
                    <div><dt>Con resultado en el periodo</dt><dd>{{ $unt['measured'] }}</dd></div>
                    <div><dt>Fórmulas verificadas</dt><dd>{{ $unt['formula_verified'] }} de {{ $unt['total'] }}</dd></div>
                    <div><dt>Con meta definida</dt><dd>{{ $unt['with_target'] }}</dd></div>
                    <div><dt>Meta alcanzada</dt><dd>{{ $unt['targets_reached'] }}</dd></div>
                </dl>
                <footer><a href="{{ route('calidad.process-map.show', ['marco' => 'unt']) }}">Mapa institucional</a><a href="{{ route('calidad.indicators.framework', ['marco' => 'unt']) }}">Indicadores</a></footer>
            </article>

            <article class="quality-frame-card">
                <header><h2>ICACIT</h2>@include('modules.calidad.partials.status', ['pair' => Labels::verification($icacitInfo['verificacion'] ?? null)])</header>
                <p class="quality-frame-lead"><b>{{ $icacit['total'] }}</b> requisitos en el catálogo preliminar (ciclo 2027)</p>
                <dl>
                    <div><dt>Con indicador vinculado</dt><dd>{{ $icacit['with_indicator'] }}</dd></div>
                    <div><dt>Con medición</dt><dd>{{ $icacit['with_measurement'] }}</dd></div>
                    <div><dt>Con evidencia aprobada</dt><dd>{{ $icacit['with_evidence'] }}</dd></div>
                    <div><dt>Evaluados por personas</dt><dd>{{ $icacit['evaluated'] }}</dd></div>
                </dl>
                <footer><a href="{{ route('calidad.process-map.show', ['marco' => 'icacit']) }}">Mapa de alineamiento</a><a href="{{ route('calidad.indicators.framework', ['marco' => 'icacit']) }}">Criterios</a></footer>
            </article>

            <article class="quality-frame-card">
                <header><h2>SINEACE</h2>@include('modules.calidad.partials.status', ['pair' => Labels::verification($sineaceInfo['verificacion'] ?? null)])</header>
                <p class="quality-frame-lead"><b>{{ $sineace['total'] }}</b> estándares cargados; criterios, evidencias e indicadores oficiales pendientes</p>
                <dl>
                    @foreach (($sineaceInfo['items'] ?? []) as $item)
                        <div><dt>{{ $item['label'] }}</dt><dd>{{ $item['loaded'] }} de {{ $item['expected'] }}</dd></div>
                    @endforeach
                </dl>
                <footer><a href="{{ route('calidad.process-map.show', ['marco' => 'sineace']) }}">Mapa de alineamiento</a><a href="{{ route('calidad.indicators.framework', ['marco' => 'sineace']) }}">Estándares</a></footer>
            </article>
        </section>

        <section class="quality-panel" aria-labelledby="load-title">
            <header class="quality-panel-heading"><div><h2 id="load-title">Estado de carga y validación</h2><p>Qué parte de cada catálogo está cargada y qué sigue pendiente de verificar contra el documento oficial.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Marco</th><th scope="col">Versión normativa</th><th scope="col">Validación</th><th scope="col">Carga</th><th scope="col">Pendientes abiertos</th></tr></thead>
                    <tbody>
                        @forelse ($catalog as $key => $info)
                            <tr>
                                <th scope="row">{{ $info['label'] }}</th>
                                <td>{{ $info['edicion'] }}</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::verification($info['verificacion'])])</td>
                                <td>@foreach ($info['items'] as $item){{ $item['label'] }}: <b>{{ $item['loaded'] }}/{{ $item['expected'] }}</b>@if (! $loop->last) · @endif @endforeach</td>
                                <td>{{ $info['pendientes'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><h3>Catálogos sin cargar</h3><p>Ejecute <code>php artisan module:migrate calidad</code> para crear y sembrar los catálogos.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="quality-dashboard-grid">
            <div class="quality-side-stack">
                <section class="quality-panel" aria-labelledby="recent-title">
                    <header class="quality-panel-heading"><div><h2 id="recent-title">Últimas mediciones</h2><p>Resultados registrados más recientemente, de cualquier periodo.</p></div></header>
                    @forelse ($recent as $row)
                        <article class="quality-indicator-row">
                            <div><span class="quality-code">{{ $row->codigo }}</span><strong>{{ $row->nombre }}</strong><small>{{ $row->periodo }}@if ($row->cohorte) · {{ $row->cohorte }}@endif</small></div>
                            <div class="quality-progress"><span><b>{{ $row->valor === null ? 'Sin valor' : number_format((float) $row->valor, 2).' '.$row->unidad_medida }}</b></span></div>
                            @include('modules.calidad.partials.status', ['pair' => Labels::dataState($row->estado_calidad)])
                        </article>
                    @empty
                        <div class="quality-empty"><h3>Aún no hay mediciones</h3><p>Cuando se registre un resultado en un indicador aparecerá aquí, con su estado de dato.</p></div>
                    @endforelse
                </section>

                <section class="quality-panel" aria-labelledby="notice-title">
                    <header class="quality-panel-heading"><div><h2 id="notice-title">Avisos de actualización normativa</h2><p>Versiones sin verificar y documentos oficiales que faltan.</p></div></header>
                    <div class="quality-notice-list">
                        @forelse ($notices as $notice)
                            <article><span class="quality-status is-{{ $notice['tone'] }}">{{ $notice['tone'] === 'danger' ? 'Falta documento' : 'Por verificar' }}</span><div><strong>{{ $notice['title'] }}</strong><small>{{ $notice['detail'] }}</small></div></article>
                        @empty
                            <p class="quality-list-empty">No hay avisos pendientes.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="quality-side-stack">
                <section class="quality-panel" aria-labelledby="evidence-title">
                    <header class="quality-panel-heading"><div><h2 id="evidence-title">Evidencias</h2><p>Estado del repositorio de acreditación.</p></div></header>
                    <dl class="quality-facts">
                        <div><dt>Cargadas</dt><dd>{{ $evidence['total'] }}</dd></div>
                        <div><dt>Por validar</dt><dd>{{ $evidence['pending_validation'] }}</dd></div>
                        <div><dt>Vencidas</dt><dd>{{ $evidence['expired'] }}</dd></div>
                        <div><dt>Sin requisito vinculado</dt><dd>{{ $evidence['unlinked'] }}</dd></div>
                        <div><dt>Requisitos sin evidencia aprobada</dt><dd>{{ $gaps['without_evidence'] }}</dd></div>
                    </dl>
                    <a class="quality-panel-action" href="{{ route('calidad.evidences') }}">Gestionar evidencias</a>
                </section>

                <section class="quality-panel" aria-labelledby="gap-title">
                    <header class="quality-panel-heading"><div><h2 id="gap-title">Brechas</h2><p>Lo que aún no sustenta un requisito.</p></div></header>
                    <dl class="quality-facts">
                        <div><dt>Requisitos con brecha</dt><dd>{{ $gaps['requirements'] }}</dd></div>
                        <div><dt>Elementos oficiales por cargar</dt><dd>{{ $gaps['open_catalog'] }}</dd></div>
                    </dl>
                    <a class="quality-panel-action" href="{{ route('calidad.gaps') }}">Ver brechas</a>
                </section>

                <section class="quality-panel" aria-labelledby="improvement-title">
                    <header class="quality-panel-heading"><div><h2 id="improvement-title">Acciones de mejora</h2><p>{{ $improvementTotals['plans'] }} planes · {{ $improvementTotals['in_progress'] }} en curso.</p></div></header>
                    <div class="quality-plan-list">
                        @forelse ($improvements as $plan)
                            <article><div><strong>{{ $plan['title'] }}</strong><small>{{ $plan['origin_code'] }} · {{ $plan['status'] }}</small></div><span>{{ number_format($plan['progress'], 0) }}%</span></article>
                        @empty
                            <p class="quality-list-empty">Sin planes de mejora registrados.</p>
                        @endforelse
                    </div>
                    <a class="quality-panel-action" href="{{ route('calidad.improvements') }}">Mejora continua</a>
                </section>
            </aside>
        </div>
    </div>
@endsection
