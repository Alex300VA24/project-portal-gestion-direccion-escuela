@extends('layouts.calidad')

@section('title', 'Evidencias')
@section('page-label', 'Evidencias')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Evidencias</h1><p>Repositorio de evidencias de acreditación. Los archivos se guardan en un disco privado y su acceso depende del nivel indicado y de sus permisos.</p></div>
            @include('modules.calidad.partials.period-form')
        </header>

        @can('calidad.cargar-evidencias')
            <section class="quality-panel" aria-labelledby="upload-title">
                <header class="quality-panel-heading"><div><h2 id="upload-title">Cargar evidencia</h2><p>Archivo (PDF, Word, Excel, CSV, imagen o texto; hasta {{ number_format(\App\Modules\Calidad\Services\EvidenceService::MAX_KB / 1024, 0) }} MB) o enlace. Quedará pendiente de validación.</p></div></header>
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
            </section>
        @endcan

        <form method="GET" class="quality-map-tools" role="search" aria-label="Filtros de evidencias">
            <input type="hidden" name="periodo" value="{{ $period?->id_periodo }}">
            <label class="quality-search"><span class="sr-only">Buscar evidencia</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Buscar por título, fuente o archivo…" autocomplete="off"></label>
            <label class="quality-select"><span>Estado</span><select name="estado" onchange="this.form.submit()"><option value="">Todos</option>@foreach (['pendiente', 'validada', 'observada', 'rechazada'] as $state)<option value="{{ $state }}" @selected($filters['estado'] === $state)>{{ Labels::evidenceState($state)[0] }}</option>@endforeach</select></label>
            <button class="quality-button" type="submit">Filtrar</button>
            <a class="quality-reset" href="{{ route('calidad.evidences', ['periodo' => $period?->id_periodo]) }}">Limpiar filtros</a>
        </form>

        <section class="quality-panel" aria-labelledby="list-title">
            <header class="quality-panel-heading"><div><h2 id="list-title">Repositorio</h2><p>{{ $evidences->count() }} evidencias visibles para usted.</p></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Evidencia</th><th scope="col">Vigencia</th><th scope="col">Acceso</th><th scope="col">Validación</th><th scope="col">Requisitos</th>@can('calidad.validar-evidencias')<th scope="col">Acción</th>@endcan</tr></thead>
                    <tbody>
                        @forelse ($evidences as $row)
                            @php $expired = $row->vigente_hasta && \Illuminate\Support\Carbon::parse($row->vigente_hasta)->isPast(); @endphp
                            <tr>
                                <th scope="row">
                                    <a href="{{ route('calidad.evidences.download', ['evidencia' => $row->id_evidencia_acred]) }}">#{{ $row->id_evidencia_acred }} · {{ $row->titulo }}</a>
                                    <small>{{ $row->tipo_fuente === 'url' ? 'Enlace externo' : $row->nombre_original.' · '.number_format(((int) $row->tamano_bytes) / 1024, 0).' KB' }}@if ($row->hash_sha256) · SHA-256 {{ substr($row->hash_sha256, 0, 12) }}…@endif</small>
                                    <small>{{ $row->fuente ?? 'Sin fuente indicada' }} · cargó {{ $row->responsable ?? '—' }}@if ($row->periodo) · {{ $row->periodo }}@endif</small>
                                </th>
                                <td>@if ($row->vigente_hasta){{ \Illuminate\Support\Carbon::parse($row->vigente_hasta)->format('d/m/Y') }}@if ($expired) <span class="quality-status is-danger">Vencida</span>@endif @else Sin vencimiento @endif</td>
                                <td>{{ Labels::accessLevel($row->permiso_acceso) }}</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::evidenceState($row->estado_validacion)])</td>
                                <td>{{ $row->n_vinculos }}</td>
                                @can('calidad.validar-evidencias')
                                    <td>
                                        <form method="POST" action="{{ route('calidad.evidences.validate', ['evidencia' => $row->id_evidencia_acred]) }}" class="quality-review-form">@csrf
                                            <input name="nota" placeholder="Motivo (obligatorio al observar o rechazar)" maxlength="1000" aria-label="Motivo">
                                            <button class="quality-button-secondary" name="decision" value="validar" type="submit">Validar</button>
                                            <button class="quality-button-secondary" name="decision" value="observar" type="submit">Observar</button>
                                            <button class="quality-button-secondary is-danger" name="decision" value="rechazar" type="submit">Rechazar</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="quality-empty"><h3>No hay evidencias para mostrar</h3><p>{{ $databaseReady ? 'Todavía no se cargó ninguna evidencia o ninguna coincide con los filtros.' : 'Ejecute php artisan module:migrate calidad.' }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
