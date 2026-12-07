@extends('layouts.calidad')

@section('title', 'Evidencias')
@section('page-label', 'Evidencias')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <x-page-header title="Evidencias" description="Repositorio de evidencias de acreditación.">
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        @can('calidad.cargar-evidencias')
            <section class="quality-panel" aria-labelledby="upload-title">
                <details class="q-collapse">
                <summary><span class="q-tile"><x-calidad.icon name="evidence" /></span><h2 id="upload-title">Cargar evidencia</h2><x-calidad.icon name="chevron" class="q-collapse-arrow" /></summary>
                <p class="q-collapse-note"><x-calidad.icon name="info" /> Archivo (hasta {{ number_format(\App\Modules\Calidad\Services\EvidenceService::MAX_KB / 1024, 0) }} MB) o enlace. Queda pendiente de validación.</p>
                <form method="POST" action="{{ route('calidad.evidences.store') }}" enctype="multipart/form-data" class="quality-form">
                    @csrf
                    <label class="quality-field quality-field-wide"><span>Título</span><input name="titulo" value="{{ old('titulo') }}" required maxlength="180"></label>
                    <label class="quality-field"><span>Archivo</span><input name="archivo" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.png,.jpg,.jpeg,.txt"></label>
                    <label class="quality-field"><span>O enlace externo</span><input name="url_externa" type="url" value="{{ old('url_externa') }}" placeholder="https://" maxlength="500"></label>
                    <label class="quality-field"><span>Fuente u origen</span><input name="fuente" value="{{ old('fuente') }}" maxlength="255" placeholder="Oficina, resolución, sistema…"></label>
                    <label class="quality-field"><span>Periodo</span><select name="id_periodo"><option value="">Sin periodo</option>@foreach ($periods as $item)<option value="{{ $item->id_periodo }}" @selected(old('id_periodo', $period?->id_periodo) == $item->id_periodo)>{{ $item->codigo }}</option>@endforeach</select></label>
                    <label class="quality-field"><span>Vigente desde</span><input name="vigente_desde" type="date" value="{{ old('vigente_desde') }}"></label>
                    <label class="quality-field"><span>Vigente hasta</span><input name="vigente_hasta" type="date" value="{{ old('vigente_hasta') }}"></label>
                    <label class="quality-field"><span>Quién puede verla</span><select name="permiso_acceso" required>@foreach (['institucional' => 'Institucional (toda cuenta del módulo)', 'comite' => 'Comité de calidad', 'restringido' => 'Restringido (responsable y validadores)'] as $value => $text)<option value="{{ $value }}" @selected(old('permiso_acceso', 'institucional') === $value)>{{ $text }}</option>@endforeach</select></label>
                    <label class="quality-field quality-field-wide"><span>Descripción</span><textarea name="descripcion" rows="2" maxlength="2000">{{ old('descripcion') }}</textarea></label>
                    <fieldset class="quality-field quality-field-wide quality-fieldset"><legend>Vincular a un requisito (opcional)</legend>
                        <label class="quality-field"><span>Requisito (identificador)</span><input name="id_requisito" type="number" min="1" value="{{ old('id_requisito') }}" placeholder="Se ve en la URL del requisito"></label>
                        <label class="quality-field"><span>Pertinencia</span><select name="pertinencia">@foreach (['directa', 'parcial', 'contextual'] as $relation)<option value="{{ $relation }}">{{ Labels::relation($relation) }}</option>@endforeach</select></label>
                        <label class="quality-field quality-field-wide"><span>Justificación</span><input name="justificacion" maxlength="1000" value="{{ old('justificacion') }}"></label>
                    </fieldset>
                    <div class="quality-form-actions"><button class="quality-button" type="submit">Cargar evidencia</button></div>
                </form>
                </details>
            </section>
        @endcan

        <form method="GET" class="quality-map-tools" role="search" aria-label="Filtros de evidencias">
            <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
            <label class="quality-search"><span class="sr-only">Buscar evidencia</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar por título, fuente o archivo…" autocomplete="off"></label>
            <label class="quality-select"><span>Estado</span><select name="estado" onchange="this.form.submit()"><option value="">Todos</option>@foreach (['pendiente', 'validada', 'observada', 'rechazada'] as $state)<option value="{{ $state }}" @selected($filters['estado'] === $state)>{{ Labels::evidenceState($state)[0] }}</option>@endforeach</select></label>
            <button class="quality-button" type="submit">Filtrar</button>
            <a class="quality-reset" href="{{ route('calidad.evidences', ['periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
        </form>

        @if ($evidences->isNotEmpty())
            @php
                $byEv = $evidences->groupBy('estado_validacion')->map->count();
                $evSegs = collect(['validada', 'pendiente', 'observada', 'rechazada'])->map(fn ($k) => [Labels::evidenceState($k)[0], (int) $byEv->get($k, 0), ['validada' => 'success', 'pendiente' => 'neutral', 'observada' => 'warning', 'rechazada' => 'danger'][$k]])->filter(fn ($s) => $s[1] > 0)->values()->all();
                $expiredCount = $evidences->filter(fn ($r) => $r->vigente_hasta && \Illuminate\Support\Carbon::parse($r->vigente_hasta)->isPast())->count();
                $byAccess = $evidences->groupBy('permiso_acceso')->map->count()->map(fn ($n, $k) => [Labels::accessLevel($k), $n, 'info'])->values()->all();
            @endphp
            <section class="q-charts" aria-label="Estadísticas de evidencias">
                <article class="q-chart-card"><header><span class="q-tile"><x-calidad.icon name="check" /></span><h2>Validación</h2></header><x-calidad.donut :segments="$evSegs" :center="$evidences->count()" caption="Evidencias" /></article>
                <article class="q-chart-card"><header><span class="q-tile is-neutral"><x-calidad.icon name="shield" /></span><h2>Acceso</h2></header><x-calidad.bars :items="$byAccess" /></article>
                <article class="q-chart-card"><header><span class="q-tile is-danger"><x-calidad.icon name="warning" /></span><h2>Vigencia</h2></header><x-calidad.donut :segments="[['Vigentes', $evidences->count() - $expiredCount, 'success'], ['Vencidas', $expiredCount, 'danger']]" :center="$expiredCount" caption="Vencidas" /></article>
            </section>
        @endif

        <section class="quality-panel" aria-labelledby="list-title">
            <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="document" /></span><div><h2 id="list-title">Repositorio</h2><p>{{ $evidences->count() }} visibles</p></div></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Evidencia</th><th scope="col"><x-calidad.icon name="calendar" /><span class="sr-only">Vigencia</span></th><th scope="col">Validación</th><th scope="col" title="Requisitos"><x-calidad.icon name="link" /><span class="sr-only">Requisitos</span></th><th scope="col"><span class="sr-only">Detalle</span></th></tr></thead>
                    <tbody>
                        @forelse ($evidencePage as $row)
                            @php $expired = $row->vigente_hasta && \Illuminate\Support\Carbon::parse($row->vigente_hasta)->isPast(); @endphp
                            <tr>
                                <th scope="row">
                                    <a href="{{ route('calidad.evidences.download', ['evidencia' => $row->id_evidencia_acred]) }}">#{{ $row->id_evidencia_acred }} · {{ $row->titulo }}</a>

                                </th>
                                <td>@if ($expired)<span class="quality-status is-danger">Vencida</span>@elseif ($row->vigente_hasta){{ \Illuminate\Support\Carbon::parse($row->vigente_hasta)->format('d/m/Y') }}@else<span title="Sin vencimiento">—</span>@endif</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::evidenceState($row->estado_validacion)])</td>
                                <td>{{ $row->n_vinculos }}</td>
                                <td>
                                    <x-calidad.detail :title="$row->titulo" :eyebrow="'Evidencia #'.$row->id_evidencia_acred" label="Detalle" compact>
                                        <dl>
                                            <div><dt>Archivo</dt><dd>{{ $row->tipo_fuente === 'url' ? 'Enlace externo' : $row->nombre_original.' · '.number_format(((int) $row->tamano_bytes) / 1024, 0).' KB' }}</dd></div>
                                            @if ($row->hash_sha256)<div><dt>SHA-256</dt><dd><code>{{ substr($row->hash_sha256, 0, 16) }}…</code></dd></div>@endif
                                            <div><dt>Fuente</dt><dd>{{ $row->fuente ?? 'Sin fuente indicada' }}</dd></div>
                                            <div><dt>Cargó</dt><dd>{{ $row->responsable ?? '—' }}@if ($row->periodo) · {{ $row->periodo }}@endif</dd></div>
                                            <div><dt>Acceso</dt><dd>{{ Labels::accessLevel($row->permiso_acceso) }}</dd></div>
                                            <div><dt>Vigencia</dt><dd>{{ $row->vigente_hasta ? \Illuminate\Support\Carbon::parse($row->vigente_hasta)->format('d/m/Y') : 'Sin vencimiento' }}</dd></div>
                                        </dl>
                                        <p><a class="quality-open-link" href="{{ route('calidad.evidences.download', ['evidencia' => $row->id_evidencia_acred]) }}">Abrir evidencia</a></p>
                                        @can('calidad.validar-evidencias')
                                            <form method="POST" action="{{ route('calidad.evidences.validate', ['evidencia' => $row->id_evidencia_acred]) }}" class="quality-review-form">@csrf
                                                <input name="nota" placeholder="Motivo (obligatorio al observar o rechazar)" maxlength="1000" aria-label="Motivo">
                                                <button class="quality-button-secondary" name="decision" value="validar" type="submit">Validar</button>
                                                <button class="quality-button-secondary" name="decision" value="observar" type="submit">Observar</button>
                                                <button class="quality-button-secondary is-danger" name="decision" value="rechazar" type="submit">Rechazar</button>
                                            </form>
                                        @endcan
                                    </x-calidad.detail>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><x-calidad.icon name="evidence" style="width:40px;height:40px" /><h3>Sin evidencias</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-list-pagination :page="$evidencePage" label="Evidencias" anchor="list-title" />
        </section>
    </div>
@endsection
