@extends('layouts.calidad')

@section('title', $process['code'].' · Mapa de procesos')
@section('page-label', 'Mapa de procesos')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="quality-page">
        <x-page-header :title="$process['name']">
            <x-slot:beforeTitle>
                <a class="quality-back" href="{{ route('calidad.process-map.show', ['marco' => 'unt', 'periodo' => $period?->id_periodo]) }}">← Mapa de Calidad UNT</a>
            </x-slot:beforeTitle>
            <p><span class="quality-code">{{ $process['code'] }}</span> @include('modules.calidad.partials.status', ['pair' => Labels::nodeState($process['state'])]) @if ($process['verification'] !== 'verificado')@include('modules.calidad.partials.status', ['pair' => Labels::verification($process['verification'])])@endif</p>
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <div class="quality-detail-grid">
            <section class="quality-panel">
                <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="process" /></span><h2>Proceso</h2></div></header>
                <div class="q-stats q-stats-pad">
                    @include('modules.calidad.partials.stat', ['icon' => 'user', 'value' => \Illuminate\Support\Str::limit($process['responsible'], 18), 'label' => 'Responsable'])
                    @include('modules.calidad.partials.stat', ['icon' => 'indicator', 'value' => $indicators->count(), 'label' => 'Indicadores'])
                    @include('modules.calidad.partials.stat', ['icon' => 'document', 'value' => $documents->count(), 'label' => 'Documentos'])
                </div>
                <div class="q-panel-actions"><x-calidad.detail title="Ficha del proceso" :eyebrow="$process['code']" label="Ver ficha" icon="document">
                <dl class="quality-dl">
                    <div><dt>Responsable de medición</dt><dd>{{ $process['responsible'] }}</dd></div>
                    <div><dt>Fuente</dt><dd>{{ $process['source'] ?? '—' }}</dd></div>
                    <div><dt>Versión</dt><dd>Compendio institucional vigente</dd></div>
                    <div><dt>Estado de verificación</dt><dd>{{ Labels::verification($process['verification'])[0] }}</dd></div>
                    @if ($process['note'])<div><dt>Nota</dt><dd>{{ $process['note'] }}</dd></div>@endif
                </dl>
                </x-calidad.detail></div>
            </section>

            <section class="quality-panel">
                <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="document" /></span><h2>Procedimientos y formatos</h2></div></header>
                <div class="quality-compact-list">
                    @forelse ($documents as $doc)
                        <article><span class="quality-file-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5"/></svg></span><div><strong>{{ $doc->nombre }}</strong><small>{{ $doc->tipo === 'procedimiento' ? 'Procedimiento' : 'Formato' }} · <span class="quality-code">{{ $doc->codigo }}</span></small></div>@if ($doc->descripcion)<x-calidad.detail :title="$doc->nombre" :eyebrow="$doc->codigo" label="Detalle" compact><p>{{ $doc->descripcion }}</p></x-calidad.detail>@endif</article>
                    @empty
                        <p class="quality-list-empty">Sin procedimientos ni formatos registrados.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="quality-panel" aria-labelledby="ind-title">
            <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="indicator" /></span><h2 id="ind-title">Indicadores</h2><x-calidad.detail title="Indicadores UNT del proceso" eyebrow="Resultado del periodo" label="Ayuda" compact><p>La fórmula oficial sigue pendiente de validación.</p></x-calidad.detail></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Indicador</th><th scope="col">Frecuencia</th><th scope="col">Resultado</th><th scope="col">Estado del dato</th><th scope="col">Meta</th></tr></thead>
                    <tbody>
                        @forelse ($indicators as $row)
                            <tr>
                                <th scope="row"><span class="quality-code">{{ $row['code'] }}</span><a href="{{ route('calidad.indicators.show', ['indicador' => $row['id'], 'periodo' => $period?->id_periodo]) }}">{{ $row['name'] }}</a></th>
                                <td>{{ $row['frequency'] }}</td>
                                <td><b>{{ $row['value'] === null ? '—' : number_format($row['value'], 2).' '.$row['unit'] }}</b></td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::dataState($row['data_state'])])</td>
                                <td>{{ $row['target'] === null ? '—' : $row['target_operator'].' '.number_format($row['target'], 0).' '.$row['unit'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><x-calidad.icon name="indicator" style="width:40px;height:40px" /><h3>Sin indicadores</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="req-title">
            <header class="quality-panel-heading"><div class="q-group-title"><span class="q-tile"><x-calidad.icon name="link" /></span><h2 id="req-title">Requisitos relacionados</h2><x-calidad.detail title="Requisitos relacionados" eyebrow="Acreditación" label="Ayuda" compact><p>Vínculos propuestos desde los indicadores del proceso. No implican cumplimiento.</p></x-calidad.detail></div></header>
            <div class="quality-table-wrap">
                <table class="quality-table">
                    <thead><tr><th scope="col">Marco</th><th scope="col">Requisito</th><th scope="col">Indicador</th><th scope="col">Relación</th><th scope="col">Revisión</th></tr></thead>
                    <tbody>
                        @forelse ($requirements as $req)
                            <tr>
                                <td>{{ Labels::marco($req->marco)['label'] }}</td>
                                <th scope="row"><a href="{{ route('calidad.requirements.show', ['requisito' => $req->id_requisito, 'periodo' => $period?->id_periodo]) }}"><span class="quality-code">{{ $req->codigo }}</span> {{ $req->nombre }}</a></th>
                                <td><span class="quality-code">{{ $req->indicador }}</span></td>
                                <td>{{ Labels::relation($req->relacion) }}</td>
                                <td>@include('modules.calidad.partials.status', ['pair' => Labels::review($req->estado_revision)])</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="quality-empty"><x-calidad.icon name="link" style="width:40px;height:40px" /><h3>Sin vínculos</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
