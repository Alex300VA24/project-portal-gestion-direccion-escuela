@extends('layouts.calidad')

@section('title', $indicator->codigo.' · Indicadores')
@section('page-label', 'Indicadores')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $slug = Labels::marco($marco)['slug'];
        $isExtra = $marco === 'EXTRA';
        $version = $versions->first();
        $computable = in_array($indicator->tipo_calculo, ['razon_porcentual', 'razon', 'conteo'], true);
        $usesDenominator = $indicator->tipo_calculo !== 'conteo';
    @endphp
    <div class="quality-page">
        <x-page-header :title="$indicator->nombre">
            <x-slot:beforeTitle>
                <a class="quality-back" href="{{ route('calidad.indicators.framework', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">← Indicadores · {{ Labels::marco($marco)['label'] }}</a>
            </x-slot:beforeTitle>
            <p><span class="quality-code">{{ $indicator->codigo }}</span>
                <span class="quality-chip is-{{ $isExtra ? 'proposed' : 'unt' }}">{{ $isExtra ? 'Propuesto, no oficial' : 'Origen: '.Labels::marco($marco)['short'] }}</span>
                @include('modules.calidad.partials.status', ['pair' => Labels::verification($indicator->estado_validacion)])</p>
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <div class="quality-detail-grid">
            <section class="quality-panel" aria-labelledby="sheet-title">
                <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="document" /></span><h2 id="sheet-title">Ficha</h2></div></header>
                <div class="q-stats q-stats-pad">
                    @include('modules.calidad.partials.stat', ['icon' => 'target', 'value' => ($current && $current['target'] !== null) ? $current['target_operator'].' '.number_format($current['target'], 0) : '—', 'label' => 'Meta'])
                    @include('modules.calidad.partials.stat', ['icon' => 'formula', 'value' => $indicator->unidad_medida ?: '—', 'label' => 'Unidad'])
                    @include('modules.calidad.partials.stat', ['icon' => 'clock', 'value' => $indicator->frecuencia ?? '—', 'label' => 'Frecuencia'])
                    @include('modules.calidad.partials.stat', ['icon' => 'check', 'value' => Labels::verification($indicator->estado_validacion)[0], 'label' => 'Validación', 'tone' => Labels::verification($indicator->estado_validacion)[1]])
                </div>
                <div class="q-panel-actions">
                    <x-calidad.detail title="Ficha técnica" :eyebrow="$indicator->codigo" label="Ver ficha completa" icon="document">
                <dl class="quality-dl">
                    <div><dt>Código</dt><dd>{{ $indicator->codigo }}</dd></div>
                    <div><dt>Definición</dt><dd>{{ $indicator->definicion ?? ($indicator->objetivo ?? 'No definida en la fuente. Pendiente de la ficha técnica oficial.') }}</dd></div>
                    <div><dt>Marco de origen</dt><dd>{{ $indicator->marco_nombre }}</dd></div>
                    <div><dt>Versión normativa</dt><dd>{{ $indicator->edicion ?? 'Sin versión registrada' }}@if ($indicator->norma)<small>{{ $indicator->norma }}</small>@endif</dd></div>
                    @if ($indicator->proceso_codigo)<div><dt>Proceso</dt><dd><a href="{{ route('calidad.process-map.process', ['proceso' => $indicator->proceso_id, 'periodo' => $period?->id_periodo]) }}">{{ $indicator->proceso_codigo }} · {{ $indicator->proceso_nombre }}</a></dd></div>@endif
                    <div><dt>Fórmula</dt><dd>
                        @if ($version?->formula_texto){{ $version->formula_texto }}
                        @elseif ($version?->formula_texto_parcial)<span class="quality-formula">{{ $version->formula_texto_parcial }}</span><small>Texto visible en la fuente; está cortado. Fórmula completa <strong>pendiente de validación</strong>: no se completa por suposición.</small>
                        @else Sin fórmula registrada @endif
                    </dd></div>
                    <div><dt>Tipo de cálculo</dt><dd>{{ Labels::calculation($indicator->tipo_calculo) }}@if ($version)<small>Versión {{ $version->version }} · {{ Labels::verification($version->estado_validacion)[0] }}</small>@endif</dd></div>
                    <div><dt>Unidad</dt><dd>{{ $indicator->unidad_medida }}</dd></div>
                    <div><dt>Frecuencia</dt><dd>{{ $indicator->frecuencia ?? 'Por definir' }}</dd></div>
                    <div><dt>Periodo / cohorte</dt><dd>{{ $period?->codigo ?? 'Sin periodo' }}@if ($indicator->usa_cohorte) · se mide por cohorte o promoción @endif</dd></div>
                    <div><dt>Fuente de datos</dt><dd>{{ $indicator->fuente_datos ?? 'Por definir' }}</dd></div>
                    <div><dt>Fuente documental</dt><dd>{{ $indicator->fuente_documento ?? '—' }}</dd></div>
                    <div><dt>Responsable de medición</dt><dd>{{ $indicator->responsable_rol ?? 'Sin responsable asignado' }}</dd></div>
                    <div><dt>Meta validada</dt><dd>
                        @if ($current && $current['target'] !== null){{ $current['target_operator'] }} {{ number_format($current['target'], 0) }} {{ $indicator->unidad_medida }}<small>{{ $current['target_source'] }}</small>
                        @else Sin meta validada<small>No se inventan metas: se cargan desde la ficha oficial.</small>@endif
                    </dd></div>
                    @if ($indicator->nota_validacion)<div><dt>Nota de validación</dt><dd>{{ $indicator->nota_validacion }}</dd></div>@endif
                </dl>
                    </x-calidad.detail>
                </div>
            </section>

            <div class="quality-side-stack">
                <section class="quality-panel" aria-labelledby="result-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-success"><x-calidad.icon name="indicator" /></span><h2 id="result-title">{{ $period?->codigo ?? 'Periodo' }}</h2></div></header>
                    @if ($current && $current['value'] !== null)
                        <div class="q-big q-big-pad"><b>{{ number_format($current['value'], 2) }}</b><small>{{ $indicator->unidad_medida }}</small></div>
                        <div class="q-stats q-stats-pad">
                            @include('modules.calidad.partials.stat', ['icon' => 'check', 'value' => Labels::dataState($current['data_state'])[0], 'label' => 'Dato', 'tone' => Labels::dataState($current['data_state'])[1]])
                            @include('modules.calidad.partials.stat', ['icon' => 'target', 'value' => Labels::target($current['target_state'])[0], 'label' => 'Meta', 'tone' => Labels::target($current['target_state'])[1]])
                        </div>
                        <div class="q-panel-actions">
                            <x-calidad.detail title="Cómo se obtuvo" eyebrow="Resultado" label="Detalle" icon="info">
                                <dl>
                                    <div><dt>Numerador</dt><dd>{{ $current['numerator'] === null ? '—' : number_format($current['numerator'], 2) }}</dd></div>
                                    <div><dt>Denominador</dt><dd>{{ $current['denominator'] === null ? '—' : number_format($current['denominator'], 2) }}</dd></div>
                                </dl>
                                <p>El resultado y la meta no son cumplimiento del requisito: eso lo evalúan las personas responsables, con evidencia.</p>
                            </x-calidad.detail>
                        </div>
                    @else
                        <div class="quality-empty"><x-calidad.icon name="clock" style="width:40px;height:40px" /><h3>Sin resultado</h3>
                            <x-calidad.detail title="Sin resultado en este periodo" eyebrow="Resultado" label="Por qué" icon="info"><p>{{ $computable ? 'Registre numerador y denominador para calcularlo.' : 'Este indicador no se calcula automáticamente hasta contar con su ficha oficial.' }}</p></x-calidad.detail>
                        </div>
                    @endif
                </section>

                @php $trend = $measurements->whereNotNull('valor')->take(8)->reverse()->values(); @endphp
                @if ($trend->count() >= 2)
                    <section class="quality-panel" aria-labelledby="trend-title">
                        <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="trend" /></span><h2 id="trend-title">Tendencia</h2></div></header>
                        <div class="q-trend-pad"><x-calidad.trend :points="$trend->map(fn ($m) => [$m->periodo, round((float) $m->valor, 2)])->all()" :target="($current && $current['target'] !== null) ? $current['target'] : null" :unit="$indicator->unidad_medida === '%' ? '%' : ''" caption="Resultado por periodo" /></div>
                    </section>
                @endif

                <section class="quality-panel" aria-labelledby="vars-title">
                    <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile is-neutral"><x-calidad.icon name="formula" /></span><h2 id="vars-title">Variables</h2></div></header>
                    @forelse ($variables as $variable)
                        <div class="quality-var"><span class="quality-code">{{ $variable->codigo_variable }}</span><div><strong>{{ ucfirst($variable->rol) }}</strong></div><x-calidad.detail :title="ucfirst($variable->rol)" :eyebrow="$variable->codigo_variable" label="Definición" compact><p>{{ $variable->definicion }}</p><p>{{ Labels::verification($variable->estado_validacion)[0] }}</p></x-calidad.detail></div>
                    @empty
                        <p class="quality-list-empty">Variables pendientes de validación.</p>
                    @endforelse
                </section>
            </div>
        </div>

        @can('calidad.registrar-mediciones')
            <section class="quality-panel" aria-labelledby="register-title">
                <header class="quality-panel-heading"><div><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="indicator" /></span><h2 id="register-title">Registrar medición</h2><x-calidad.detail title="Cómo se registra" eyebrow="Medición" label="Ayuda" compact><p>El sistema calcula el resultado; usted solo aporta las variables. Si ya existe una medición para el periodo y la cohorte, se corrige y queda auditada.</p></x-calidad.detail></div></div></header>
                @if (! $computable)
                    <div class="quality-notice is-warning"><strong>Cálculo no automatizado.</strong><span>Este indicador es cualitativo o su fórmula oficial sigue pendiente. Registre el informe como evidencia desde <a href="{{ route('calidad.evidences') }}">Evidencias</a>.</span></div>
                @elseif ($periods->isEmpty())
                    <div class="quality-notice is-warning"><strong>No hay periodos académicos.</strong><span>Registre uno en <code>core.periodo_academico</code> para guardar mediciones.</span></div>
                @else
                    <form method="POST" action="{{ route('calidad.indicators.measurements.store', ['indicador' => $indicator->id_indicador]) }}" class="quality-form">
                        @csrf
                        <label class="quality-field"><span>Periodo</span><select name="id_periodo" required>@foreach ($periods as $item)<option value="{{ $item->id_periodo }}" @selected(old('id_periodo', $period?->id_periodo) == $item->id_periodo)>{{ $item->codigo }}</option>@endforeach</select></label>
                        @if ($indicator->usa_cohorte)<label class="quality-field"><span>Cohorte o promoción</span><input name="cohorte" value="{{ old('cohorte') }}" maxlength="40" required></label>@endif
                        <label class="quality-field"><span>{{ $usesDenominator ? 'Numerador' : 'Cantidad' }}</span><input name="numerador" type="number" step="any" min="0" value="{{ old('numerador') }}"></label>
                        @if ($usesDenominator)<label class="quality-field"><span>Denominador</span><input name="denominador" type="number" step="any" min="0" value="{{ old('denominador') }}"><small>Debe ser mayor que 0. Sin datos: deje ambos vacíos.</small></label>@endif
                        <label class="quality-field quality-field-wide"><span>Observación</span><textarea name="observacion" rows="2" maxlength="1000">{{ old('observacion') }}</textarea></label>
                        <div class="quality-form-actions"><button class="quality-button" type="submit">Guardar medición</button></div>
                    </form>
                @endif
            </section>
        @endcan

        <section class="quality-panel" aria-labelledby="history-title">
            <header class="quality-panel-heading"><div><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="clock" /></span><h2 id="history-title">Historial</h2></div></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Periodo</th><th scope="col">Cohorte</th><th scope="col">Resultado</th><th scope="col">Dato</th><th scope="col"><span class="sr-only">Detalle</span></th>@can('calidad.validar-evidencias')<th scope="col">Validación</th>@endcan</tr></thead>
                    <tbody>
                        @forelse ($measurements as $row)
                            <tr>
                                <th scope="row">{{ $row->periodo }}</th>
                                <td>{{ $row->cohorte ?? '—' }}</td>
                                <td><b>{{ $row->valor === null ? '—' : number_format((float) $row->valor, 2).' '.$indicator->unidad_medida }}</b></td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::dataState($row->estado_calidad)])</td>
                                <td><x-calidad.detail :title="'Medición '.$row->periodo" :eyebrow="$indicator->codigo" label="Detalle" compact>
                                    <dl>
                                        <div><dt>Numerador</dt><dd>{{ $row->numerador === null ? '—' : number_format((float) $row->numerador, 2) }}</dd></div>
                                        <div><dt>Denominador</dt><dd>{{ $row->denominador === null ? '—' : number_format((float) $row->denominador, 2) }}</dd></div>
                                        <div><dt>Cálculo</dt><dd>v{{ $row->version_calculo ?? '—' }}</dd></div>
                                        <div><dt>Registró</dt><dd>{{ $row->registrado_por ?? 'Importación' }} · {{ \Illuminate\Support\Carbon::parse($row->registrado_en)->format('d/m/Y H:i') }} · {{ $row->origen_datos }}</dd></div>
                                        @if ($row->observacion)<div><dt>Observación</dt><dd>{{ $row->observacion }}</dd></div>@endif
                                    </dl>
                                </x-calidad.detail></td>
                                @can('calidad.validar-evidencias')
                                    <td>
                                        <form method="POST" action="{{ route('calidad.measurements.validate', ['medicion' => $row->id_medicion]) }}" class="quality-inline-form">@csrf
                                            <button class="quality-button-secondary" name="decision" value="validar" type="submit">Validar</button>
                                            <button class="quality-button-secondary" name="decision" value="observar" type="submit">Observar</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><x-calidad.icon name="indicator" style="width:40px;height:40px" /><h3>Sin mediciones</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="links-title">
            <header class="quality-panel-heading"><div><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="link" /></span><h2 id="links-title">Requisitos que apoya</h2></div></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Requisito</th><th scope="col">Relación</th><th scope="col">Revisión</th><th scope="col">Evaluación</th><th scope="col"><span class="sr-only">Detalle</span></th></tr></thead>
                    <tbody>
                        @forelse ($links as $link)
                            <tr>
                                <th scope="row"><span class="quality-chip is-{{ strtolower($link->marco) }}">{{ Labels::marco($link->marco)['short'] }}</span><a href="{{ route('calidad.requirements.show', ['requisito' => $link->id_requisito, 'periodo' => $period?->id_periodo]) }}"><span class="quality-code">{{ $link->codigo }}</span> {{ $link->nombre }}</a></th>
                                <td>{{ Labels::relation($link->relacion) }}</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::review($link->estado_revision)])</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::evaluation($link->evaluacion)])</td>
                                <td><x-calidad.detail :title="$link->nombre" :eyebrow="$link->codigo" label="Justificación" compact><p>{{ $link->justificacion }}</p><p><small>Fuente: {{ $link->fuente }}</small></p></x-calidad.detail></td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><x-calidad.icon name="link" style="width:40px;height:40px" /><h3>Sin vínculos</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($evidences->isNotEmpty())
            <section class="quality-panel" aria-labelledby="evi-title">
                <header class="quality-panel-heading"><div><h2 id="evi-title">Evidencia de las mediciones</h2></div></header>
                <div class="quality-compact-list">
                    @foreach ($evidences as $evidence)<article><span class="quality-file-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5"/></svg></span><div><strong><a href="{{ route('calidad.evidences.download', ['evidencia' => $evidence->id_evidencia_acred]) }}">{{ $evidence->titulo }}</a></strong><small>{{ Labels::evidenceState($evidence->estado_validacion)[0] }}</small></div></article>@endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
