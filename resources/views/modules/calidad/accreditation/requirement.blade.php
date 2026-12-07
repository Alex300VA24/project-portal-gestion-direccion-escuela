@extends('layouts.calidad')

@section('title', $requirement->codigo.' · Requisito')
@section('page-label', 'Requisitos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    @php
        $slug = Labels::marco($marco)['slug'];
        $validEvidence = $node['evidences'] ?? 0;
    @endphp
    <div class="quality-page">
        <x-page-header :title="$requirement->nombre">
            <x-slot:beforeTitle>
                <a class="quality-back" href="{{ route('calidad.process-map.show', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">← Mapa de alineamiento · {{ Labels::marco($marco)['label'] }}</a>
            </x-slot:beforeTitle>
            <p><span class="quality-code">{{ $requirement->codigo }}</span> <span class="quality-node-type">{{ Labels::requirementType($requirement->tipo) }}</span>
                @if ($node)@include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])@endif
                @include('modules.calidad.partials.status', ['pair' => Labels::verification($requirement->estado_verificacion)])</p>
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <div class="quality-notice is-info" role="note"><strong>Estado de alineamiento, no de acreditación.</strong><span>El estado resume vínculos, mediciones y evidencias aprobadas. Que un requisito «cumple» es un juicio humano con sustento y evidencia, y solo vale como autoevaluación interna.</span></div>

        <div class="quality-detail-grid">
            <section class="quality-panel" aria-labelledby="req-sheet">
                <header class="quality-panel-heading"><div><h2 id="req-sheet">Ficha del requisito</h2></div></header>
                <dl class="quality-dl">
                    <div><dt>Marco y versión</dt><dd>{{ Labels::marco($marco)['label'] }} · {{ $requirement->edicion }}@if ($requirement->norma)<small>{{ $requirement->norma }}</small>@endif</dd></div>
                    <div><dt>Código oficial</dt><dd>{{ $requirement->codigo_oficial ?? 'Pendiente de validación: la matriz solo trae un identificador interno.' }}</dd></div>
                    @if ($requirement->padre_id)<div><dt>Pertenece a</dt><dd><a href="{{ route('calidad.requirements.show', ['requisito' => $requirement->padre_id, 'periodo' => $period?->id_periodo]) }}">{{ $requirement->padre_codigo }} · {{ $requirement->padre_nombre }}</a></dd></div>@endif
                    <div><dt>Descripción</dt><dd>{{ $requirement->texto ?? 'Sin texto oficial cargado.' }}</dd></div>
                    <div><dt>Evidencia sugerida</dt><dd>{{ $requirement->evidencia_sugerida ?? '—' }}</dd></div>
                    <div><dt>Cobertura estimada (matriz preliminar)</dt><dd>{{ $requirement->cobertura_estimada ?? '—' }}<small>Estimación de diseño; no equivale a cumplimiento.</small></dd></div>
                    <div><dt>Fuente</dt><dd>{{ $requirement->fuente }}</dd></div>
                </dl>
            </section>

            <div class="quality-side-stack">
                <section class="quality-panel" aria-labelledby="eval-title">
                    <header class="quality-panel-heading"><div><h2 id="eval-title">Evaluación humana</h2><p>Periodo {{ $period?->codigo ?? '—' }}</p></div></header>
                    <div class="quality-eval-now">@include('modules.calidad.partials.status', ['pair' => Labels::evaluation($node['evaluation'] ?? null)])<small>{{ $validEvidence }} evidencia(s) validada(s) y aprobada(s)</small></div>
                    @can('calidad.evaluar-requisitos')
                        @if ($periods->isEmpty())
                            <p class="quality-list-empty">Registre un periodo en <code>core.periodo_academico</code> para evaluar.</p>
                        @else
                            <form method="POST" action="{{ route('calidad.requirements.evaluate', ['requisito' => $requirement->id_requisito]) }}" class="quality-form quality-form-stack">
                                @csrf
                                <label class="quality-field"><span>Periodo</span><select name="id_periodo" required>@foreach ($periods as $item)<option value="{{ $item->id_periodo }}" @selected(old('id_periodo', $period?->id_periodo) == $item->id_periodo)>{{ $item->codigo }}</option>@endforeach</select></label>
                                <label class="quality-field"><span>Evaluación</span><select name="estado" required>@foreach (['en_revision', 'cumple', 'cumple_parcial', 'no_cumple', 'no_aplica'] as $state)<option value="{{ $state }}" @selected(old('estado') === $state)>{{ Labels::evaluation($state)[0] }}</option>@endforeach</select></label>
                                <label class="quality-field"><span>Sustento</span><textarea name="sustento" rows="3" required minlength="10" maxlength="3000">{{ old('sustento') }}</textarea><small>«Cumple» y «Cumple parcialmente» exigen al menos una evidencia validada, vigente y con vínculo aprobado.</small></label>
                                <div class="quality-form-actions"><button class="quality-button" type="submit">Registrar evaluación</button></div>
                            </form>
                        @endif
                    @endcan
                </section>
            </div>
        </div>

        @if ($children->isNotEmpty())
            <section class="quality-panel" aria-labelledby="children-title">
                <header class="quality-panel-heading"><div><h2 id="children-title">Elementos que lo componen</h2></div></header>
                <div class="quality-node-grid quality-node-grid-inner">@foreach ($children as $child)@include('modules.calidad.partials.node-card', ['node' => $child])@endforeach</div>
            </section>
        @endif

        <section class="quality-panel" aria-labelledby="ind-title">
            <header class="quality-panel-heading"><div><h2 id="ind-title">Indicadores vinculados</h2><p>Cada vínculo guarda nivel, justificación y fuente. Rechazar exige motivo.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Indicador</th><th scope="col">Relación</th><th scope="col">Justificación y fuente</th><th scope="col">Resultado del periodo</th><th scope="col">Revisión</th>@can('calidad.aprobar-vinculos')<th scope="col">Acción</th>@endcan</tr></thead>
                    <tbody>
                        @forelse ($indicators as $row)
                            <tr>
                                <th scope="row"><span class="quality-chip is-{{ $row->marco === 'EXTRA' ? 'proposed' : 'unt' }}">{{ $row->marco === 'EXTRA' ? 'Propuesto' : 'Origen: UNT' }}</span><a href="{{ route('calidad.indicators.show', ['indicador' => $row->id_indicador, 'periodo' => $period?->id_periodo]) }}"><span class="quality-code">{{ $row->codigo }}</span> {{ $row->nombre }}</a></th>
                                <td>{{ Labels::relation($row->relacion) }}</td>
                                <td>{{ $row->justificacion }}<small>Fuente: {{ $row->vinculo_fuente }}</small></td>
                                <td>{{ $row->valor === null ? 'Sin resultado' : number_format((float) $row->valor, 2).' '.$row->unidad_medida }}<small>{{ Labels::dataState($row->estado_calidad)[0] }}</small></td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::review($row->estado_revision)])</td>
                                @can('calidad.aprobar-vinculos')
                                    <td>
                                        <form method="POST" action="{{ route('calidad.indicator-links.review', ['vinculo' => $row->id_vinculo]) }}" class="quality-review-form">@csrf
                                            <select name="relacion" aria-label="Nivel de relación">@foreach (['directa', 'parcial', 'contextual'] as $relation)<option value="{{ $relation }}" @selected($row->relacion === $relation)>{{ Labels::relation($relation) }}</option>@endforeach</select>
                                            <input name="nota" placeholder="Nota o motivo" maxlength="1000" aria-label="Nota o motivo">
                                            <button class="quality-button-secondary" name="decision" value="aprobar" type="submit">Aprobar</button>
                                            <button class="quality-button-secondary is-danger" name="decision" value="rechazar" type="submit">Rechazar</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="quality-empty"><h3>Sin indicadores vinculados</h3><p>Este requisito no tiene medición que lo respalde. Proponga un vínculo o registre una brecha.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @can('calidad.proponer-vinculos')
                <form method="POST" action="{{ route('calidad.requirements.indicator-links.store', ['requisito' => $requirement->id_requisito]) }}" class="quality-form quality-form-inline">
                    @csrf
                    <label class="quality-field"><span>Proponer indicador</span><select name="id_indicador" required><option value="">Elija un indicador…</option>@foreach ($indicatorOptions as $option)<option value="{{ $option['id'] }}">{{ \Illuminate\Support\Str::limit($option['label'], 90) }}</option>@endforeach</select></label>
                    <label class="quality-field"><span>Relación</span><select name="relacion" required>@foreach (['directa', 'parcial', 'contextual'] as $relation)<option value="{{ $relation }}">{{ Labels::relation($relation) }}</option>@endforeach</select></label>
                    <label class="quality-field quality-field-wide"><span>Justificación</span><input name="justificacion" required minlength="10" maxlength="1000" placeholder="Por qué este indicador sustenta el requisito"></label>
                    <div class="quality-form-actions"><button class="quality-button" type="submit">Proponer vínculo</button></div>
                </form>
            @endcan
        </section>

        <section class="quality-panel" aria-labelledby="evi-title">
            <header class="quality-panel-heading"><div><h2 id="evi-title">Evidencias vinculadas</h2><p>Solo cuentan las evidencias validadas, vigentes y con vínculo aprobado.</p></div><a href="{{ route('calidad.evidences') }}">Repositorio</a></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Evidencia</th><th scope="col">Pertinencia</th><th scope="col">Justificación</th><th scope="col">Evidencia</th><th scope="col">Vínculo</th>@can('calidad.aprobar-vinculos')<th scope="col">Acción</th>@endcan</tr></thead>
                    <tbody>
                        @forelse ($evidences as $row)
                            <tr>
                                <th scope="row"><a href="{{ route('calidad.evidences.download', ['evidencia' => $row->id_evidencia_acred]) }}">#{{ $row->id_evidencia_acred }} · {{ $row->titulo }}</a><small>{{ $row->tipo_fuente === 'url' ? 'Enlace externo' : 'Archivo' }} · acceso {{ Labels::accessLevel($row->permiso_acceso) }}@if ($row->vigente_hasta) · vigente hasta {{ \Illuminate\Support\Carbon::parse($row->vigente_hasta)->format('d/m/Y') }}@endif</small></th>
                                <td>{{ Labels::relation($row->pertinencia) }}</td>
                                <td>{{ $row->justificacion }}</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::evidenceState($row->estado_validacion)])</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::review($row->estado_revision)])</td>
                                @can('calidad.aprobar-vinculos')
                                    <td>
                                        <form method="POST" action="{{ route('calidad.evidence-links.review', ['vinculo' => $row->id_vinculo_evidencia]) }}" class="quality-review-form">@csrf
                                            <input name="nota" placeholder="Nota o motivo" maxlength="1000" aria-label="Nota o motivo">
                                            <button class="quality-button-secondary" name="decision" value="aprobar" type="submit">Aprobar</button>
                                            <button class="quality-button-secondary is-danger" name="decision" value="rechazar" type="submit">Rechazar</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="quality-empty"><h3>Sin evidencias</h3><p>Aún no hay evidencia vinculada. Sin evidencia aprobada el requisito no puede evaluarse como cumplido.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @can('calidad.cargar-evidencias')
                <form method="POST" action="{{ route('calidad.requirements.evidence-links.store', ['requisito' => $requirement->id_requisito]) }}" class="quality-form quality-form-inline">
                    @csrf
                    <label class="quality-field"><span>Vincular evidencia existente</span><select name="id_evidencia_acred" required><option value="">Elija una evidencia…</option>@foreach ($evidenceOptions as $option)<option value="{{ $option['id'] }}">{{ \Illuminate\Support\Str::limit($option['label'], 90) }}</option>@endforeach</select></label>
                    <label class="quality-field"><span>Pertinencia</span><select name="pertinencia" required>@foreach (['directa', 'parcial', 'contextual'] as $relation)<option value="{{ $relation }}">{{ Labels::relation($relation) }}</option>@endforeach</select></label>
                    <label class="quality-field quality-field-wide"><span>Justificación</span><input name="justificacion" required minlength="10" maxlength="1000" placeholder="Qué demuestra esta evidencia respecto del requisito"></label>
                    <div class="quality-form-actions"><button class="quality-button" type="submit">Vincular evidencia</button></div>
                </form>
            @endcan
        </section>

        <section class="quality-panel" aria-labelledby="hist-title">
            <header class="quality-panel-heading"><div><h2 id="hist-title">Historial de evaluaciones</h2></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Fecha</th><th scope="col">Periodo</th><th scope="col">Evaluación</th><th scope="col">Sustento</th><th scope="col">Evaluador</th></tr></thead>
                    <tbody>
                        @forelse ($evaluations as $row)
                            <tr><th scope="row">{{ \Illuminate\Support\Carbon::parse($row->evaluado_en)->format('d/m/Y H:i') }}</th><td>{{ $row->periodo }}</td><td>@include('modules.calidad.partials.status', ['pair' => Labels::evaluation($row->estado)])</td><td>{{ $row->sustento }}</td><td>{{ $row->evaluador ?? '—' }}</td></tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><h3>Sin evaluaciones</h3><p>Nadie ha evaluado este requisito todavía.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="mej-title">
            <header class="quality-panel-heading"><div><h2 id="mej-title">Acciones de mejora</h2></div><a href="{{ route('calidad.improvements') }}">Mejora continua</a></header>
            <div class="quality-plan-list">
                @forelse ($improvements as $plan)<article><div><strong>{{ $plan->titulo }}</strong><small>{{ $plan->estado }}</small></div></article>@empty<p class="quality-list-empty">Sin planes de mejora vinculados a este requisito.</p>@endforelse
            </div>
        </section>
    </div>
@endsection
