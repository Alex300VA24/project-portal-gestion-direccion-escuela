@extends('layouts.calidad')

@section('title', 'Inicio')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <header class="quality-page-heading">
            <div>
                <h1>Calidad y Acreditación</h1>
                <p>Ingeniería Informática UNT: indicadores, evidencias y mejora continua en tres marcos.</p>
            </div>
            @include('modules.calidad.partials.period-form')
        </header>

        <div class="q-hint is-info" role="note">
            <x-calidad.icon name="info" /><span>El avance documental no es acreditación.</span>
            <x-calidad.detail title="Avance documental y acreditación" eyebrow="Importante" label="Más info">
                <p>Las cifras de esta pantalla miden cobertura de catálogo, evidencias y evaluaciones registradas en este sistema. La acreditación la otorgan ICACIT y SINEACE; aquí nunca se declara ni se calcula como porcentaje.</p>
            </x-calidad.detail>
        </div>

        @if ($databaseReady && $period === null)
            <div class="q-hint" role="status">
                <x-calidad.icon name="calendar" /><span>No hay periodos académicos registrados.</span>
                <x-calidad.detail title="Sin periodos académicos" eyebrow="Configuración" label="Más info">
                    <p>Las mediciones y evaluaciones se guardan por periodo. Registre uno en <code>core.periodo_academico</code> para empezar a cargar resultados.</p>
                </x-calidad.detail>
            </div>
        @endif

        <section class="quality-frame-cards" aria-label="Resumen por marco">
            @php
                $untInfo = $catalog->get('UNT'); $icacitInfo = $catalog->get('ICACIT'); $sineaceInfo = $catalog->get('SINEACE');
                $frames = [
                    [
                        'title' => 'Calidad UNT', 'icon' => 'building', 'info' => $untInfo, 'slug' => 'unt',
                        'lead' => $unt['total'].' de '.$unt['expected'].' indicadores del compendio disponibles',
                        'stats' => [['indicator', $unt['measured'], 'Con resultado'], ['formula', $unt['formula_verified'], 'Fórmulas'], ['target', $unt['with_target'], 'Con meta']],
                        'detail' => [['Con resultado en el periodo', $unt['measured']], ['Fórmulas verificadas', $unt['formula_verified'].' de '.$unt['total']], ['Con meta definida', $unt['with_target']], ['Meta alcanzada', $unt['targets_reached']]],
                        'links' => [['calidad.process-map.show', 'Mapa institucional', 'process'], ['calidad.indicators.framework', 'Indicadores', 'indicator']],
                    ],
                    [
                        'title' => 'ICACIT', 'icon' => 'award', 'info' => $icacitInfo, 'slug' => 'icacit',
                        'lead' => $icacit['total'].' requisitos del catálogo preliminar (ciclo 2027)',
                        'stats' => [['link', $icacit['with_indicator'], 'Con indicador'], ['indicator', $icacit['with_measurement'], 'Medidos'], ['evidence', $icacit['with_evidence'], 'Con evidencia']],
                        'detail' => [['Con indicador vinculado', $icacit['with_indicator']], ['Con medición', $icacit['with_measurement']], ['Con evidencia aprobada', $icacit['with_evidence']], ['Evaluados por personas', $icacit['evaluated']]],
                        'links' => [['calidad.process-map.show', 'Mapa', 'process'], ['calidad.indicators.framework', 'Criterios', 'indicator']],
                    ],
                    [
                        'title' => 'SINEACE', 'icon' => 'shield', 'info' => $sineaceInfo, 'slug' => 'sineace',
                        'lead' => $sineace['total'].' estándares cargados; resto pendiente',
                        'stats' => [['layers', $sineace['total'], 'Estándares']],
                        'detail' => collect($sineaceInfo['items'] ?? [])->map(fn ($item) => [$item['label'], $item['loaded'].' de '.$item['expected']])->all(),
                        'links' => [['calidad.process-map.show', 'Mapa', 'process'], ['calidad.indicators.framework', 'Estándares', 'indicator']],
                    ],
                ];
            @endphp

            @foreach ($frames as $frame)
                <article class="quality-frame-card">
                    <div class="q-frame-top">
                        <span class="q-tile"><x-calidad.icon :name="$frame['icon']" /></span>
                        <div><h2>{{ $frame['title'] }}</h2>@include('modules.calidad.partials.status', ['pair' => Labels::verification($frame['info']['verificacion'] ?? null)])</div>
                    </div>
                    <p class="quality-frame-lead">{{ $frame['lead'] }}</p>
                    <div class="q-stats">
                        @foreach ($frame['stats'] as [$statIcon, $statValue, $statLabel])
                            @include('modules.calidad.partials.stat', ['icon' => $statIcon, 'value' => $statValue, 'label' => $statLabel])
                        @endforeach
                    </div>
                    <footer>
                        @foreach ($frame['links'] as [$linkRoute, $linkText, $linkIcon])
                            <a href="{{ route($linkRoute, ['marco' => $frame['slug']]) }}">{{ $linkText }}</a>
                        @endforeach
                        <x-calidad.detail :title="'Detalle de '.$frame['title']" eyebrow="Resumen por marco" label="Detalle" compact>
                            <dl>@foreach ($frame['detail'] as [$detailLabel, $detailValue])<div><dt>{{ $detailLabel }}</dt><dd>{{ $detailValue }}</dd></div>@endforeach</dl>
                            @if ($frame['title'] === 'SINEACE')<p>Criterios, evidencias e indicadores oficiales pendientes de carga.</p>@endif
                        </x-calidad.detail>
                    </footer>
                </article>
            @endforeach
        </section>

        @php
            $evOk = max(0, $evidence['total'] - $evidence['pending_validation'] - $evidence['expired']);
            $planRest = max(0, $improvementTotals['plans'] - $improvementTotals['in_progress']);
        @endphp
        <section class="q-charts" aria-label="Estadísticas de calidad">
            <article class="q-chart-card">
                <header><span class="q-tile is-success"><x-calidad.icon name="indicator" /></span><h2>Indicadores UNT</h2>
                    <x-calidad.detail title="Indicadores UNT" eyebrow="Estadística" label="Detalle" compact>
                        <p>{{ $unt['total'] }} de {{ $unt['expected'] }} indicadores del compendio están cargados. Las barras muestran cuántos tienen resultado, fórmula verificada, meta y meta alcanzada en el periodo.</p>
                    </x-calidad.detail></header>
                <x-calidad.bars :items="[['Con resultado', $unt['measured'], 'success', max($unt['total'], 1)], ['Fórmula verificada', $unt['formula_verified'], 'info', max($unt['total'], 1)], ['Con meta', $unt['with_target'], 'warning', max($unt['total'], 1)], ['Meta lograda', $unt['targets_reached'], 'success', max($unt['total'], 1)]]" />
            </article>
            <article class="q-chart-card">
                <header><span class="q-tile"><x-calidad.icon name="award" /></span><h2>Cobertura ICACIT</h2>
                    <x-calidad.detail title="Cobertura ICACIT" eyebrow="Estadística" label="Detalle" compact>
                        <p>De {{ $icacit['total'] }} requisitos del catálogo preliminar: {{ $icacit['with_indicator'] }} con indicador, {{ $icacit['with_measurement'] }} con medición y {{ $icacit['with_evidence'] }} con evidencia aprobada. Esto es cobertura documental, no acreditación.</p>
                    </x-calidad.detail></header>
                <x-calidad.bars :items="[['Con indicador', $icacit['with_indicator'], 'info', max($icacit['total'], 1)], ['Medidos', $icacit['with_measurement'], 'success', max($icacit['total'], 1)], ['Con evidencia', $icacit['with_evidence'], 'success', max($icacit['total'], 1)], ['Evaluados', $icacit['evaluated'], 'neutral', max($icacit['total'], 1)]]" />
            </article>
            <article class="q-chart-card">
                <header><span class="q-tile"><x-calidad.icon name="evidence" /></span><h2>Evidencias</h2></header>
                <x-calidad.donut :segments="[['Al día', $evOk, 'success'], ['Por validar', $evidence['pending_validation'], 'warning'], ['Vencidas', $evidence['expired'], 'danger']]" :center="$evidence['total']" caption="Estado del repositorio" />
            </article>
            <article class="q-chart-card">
                <header><span class="q-tile"><x-calidad.icon name="cycle" /></span><h2>Mejora continua</h2></header>
                <x-calidad.donut :segments="[['En curso', $improvementTotals['in_progress'], 'info'], ['Otros', $planRest, 'neutral']]" :center="$improvementTotals['plans']" caption="Planes de mejora" />
            </article>
        </section>

        <div class="q-hint is-info">
            <x-calidad.icon name="layers" /><span>Estado de carga y validación de los catálogos.</span>
            <x-calidad.detail title="Estado de carga y validación" eyebrow="Catálogos" label="Ver tabla">
                <p>Qué parte de cada catálogo está cargada y qué sigue pendiente de verificar contra el documento oficial.</p>
                @forelse ($catalog as $key => $info)
                    <div>
                        <strong>{{ $info['label'] }}</strong> · {{ $info['edicion'] }} @include('modules.calidad.partials.status', ['pair' => Labels::verification($info['verificacion'])])
                        <dl>
                            @foreach ($info['items'] as $item)<div><dt>{{ $item['label'] }}</dt><dd>{{ $item['loaded'] }} de {{ $item['expected'] }}</dd></div>@endforeach
                            <div><dt>Pendientes abiertos</dt><dd>{{ $info['pendientes'] }}</dd></div>
                        </dl>
                    </div>
                @empty
                    <p>Catálogos sin cargar. Ejecute <code>php artisan module:migrate calidad</code> para crear y sembrar los catálogos.</p>
                @endforelse
            </x-calidad.detail>
        </div>

        <div class="quality-dashboard-grid">
            <div class="quality-side-stack">
                <section class="quality-panel" aria-labelledby="recent-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="trend" /></span><h2 id="recent-title">Últimas mediciones</h2></div></header>
                    @forelse ($recent as $row)
                        <article class="quality-indicator-row">
                            <div><span class="quality-code">{{ $row->codigo }}</span><strong>{{ $row->nombre }}</strong><small>{{ $row->periodo }}@if ($row->cohorte) · {{ $row->cohorte }}@endif</small></div>
                            <div class="quality-progress"><span><b>{{ $row->valor === null ? 'Sin valor' : number_format((float) $row->valor, 2).' '.$row->unidad_medida }}</b></span></div>
                            @include('modules.calidad.partials.status', ['pair' => Labels::dataState($row->estado_calidad)])
                        </article>
                    @empty
                        <div class="quality-empty"><x-calidad.icon name="indicator" style="width:40px;height:40px" /><h3>Aún no hay mediciones</h3><p>Aparecerán aquí al registrar un resultado.</p></div>
                    @endforelse
                </section>

                <section class="quality-panel" aria-labelledby="notice-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-warning"><x-calidad.icon name="warning" /></span><h2 id="notice-title">Avisos normativos</h2></div></header>
                    <div class="quality-notice-list">
                        @forelse ($notices as $notice)
                            <article>
                                <span class="quality-status is-{{ $notice['tone'] }}">{{ $notice['tone'] === 'danger' ? 'Falta documento' : 'Por verificar' }}</span>
                                <div><strong>{{ $notice['title'] }}</strong></div>
                                <x-calidad.detail :title="$notice['title']" eyebrow="Aviso normativo" label="Ver detalle" compact><p>{{ $notice['detail'] }}</p></x-calidad.detail>
                            </article>
                        @empty
                            <p class="quality-list-empty">No hay avisos pendientes.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="quality-side-stack">
                <section class="quality-panel" aria-labelledby="evidence-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="evidence" /></span><h2 id="evidence-title">Evidencias</h2></div></header>
                    <div class="q-stats" style="padding: 16px 18px 6px">
                        @include('modules.calidad.partials.stat', ['icon' => 'document', 'value' => $evidence['total'], 'label' => 'Cargadas'])
                        @include('modules.calidad.partials.stat', ['icon' => 'clock', 'value' => $evidence['pending_validation'], 'label' => 'Por validar', 'tone' => $evidence['pending_validation'] > 0 ? 'warning' : 'neutral'])
                        @include('modules.calidad.partials.stat', ['icon' => 'warning', 'value' => $evidence['expired'], 'label' => 'Vencidas', 'tone' => $evidence['expired'] > 0 ? 'danger' : 'neutral'])
                    </div>
                    <div class="q-card-foot" style="margin: 6px 18px 14px; border-top: 0">
                        <a class="quality-panel-action" href="{{ route('calidad.evidences') }}">Gestionar evidencias</a>
                        <x-calidad.detail title="Estado del repositorio" eyebrow="Evidencias" label="Detalle" compact>
                            <dl>
                                <div><dt>Cargadas</dt><dd>{{ $evidence['total'] }}</dd></div>
                                <div><dt>Por validar</dt><dd>{{ $evidence['pending_validation'] }}</dd></div>
                                <div><dt>Vencidas</dt><dd>{{ $evidence['expired'] }}</dd></div>
                                <div><dt>Sin requisito vinculado</dt><dd>{{ $evidence['unlinked'] }}</dd></div>
                                <div><dt>Requisitos sin evidencia aprobada</dt><dd>{{ $gaps['without_evidence'] }}</dd></div>
                            </dl>
                        </x-calidad.detail>
                    </div>
                </section>

                <section class="quality-panel" aria-labelledby="gap-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-danger"><x-calidad.icon name="gap" /></span><h2 id="gap-title">Brechas</h2></div></header>
                    <div class="q-stats" style="padding: 16px 18px 6px">
                        @include('modules.calidad.partials.stat', ['icon' => 'gap', 'value' => $gaps['requirements'], 'label' => 'Requisitos', 'tone' => $gaps['requirements'] > 0 ? 'danger' : 'neutral'])
                        @include('modules.calidad.partials.stat', ['icon' => 'layers', 'value' => $gaps['open_catalog'], 'label' => 'Por cargar'])
                    </div>
                    <div class="q-card-foot" style="margin: 6px 18px 14px; border-top: 0"><a class="quality-panel-action" href="{{ route('calidad.gaps') }}">Ver brechas</a></div>
                </section>

                <section class="quality-panel" aria-labelledby="improvement-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="cycle" /></span><div><h2 id="improvement-title">Mejora continua</h2><p>{{ $improvementTotals['plans'] }} planes · {{ $improvementTotals['in_progress'] }} en curso</p></div></div></header>
                    <div class="quality-plan-list">
                        @forelse ($improvements as $plan)
                            <article><div><strong>{{ $plan['title'] }}</strong><small>{{ $plan['origin_code'] }} · {{ $plan['status'] }}</small></div><span>{{ number_format($plan['progress'], 0) }}%</span></article>
                        @empty
                            <p class="quality-list-empty">Sin planes de mejora registrados.</p>
                        @endforelse
                    </div>
                    <a class="quality-panel-action" href="{{ route('calidad.improvements') }}">Ver planes</a>
                </section>
            </aside>
        </div>
    </div>
@endsection
