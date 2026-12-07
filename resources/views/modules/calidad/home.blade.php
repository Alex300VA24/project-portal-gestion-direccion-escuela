@extends('layouts.calidad')

@section('title', 'Inicio')

@php use App\Modules\Calidad\Support\Labels; @endphp

@section('content')
    <div class="calidad-home">
        <x-page-header title="Calidad y Acreditación" :class="config('portal.images.escuela') ? 'has-photo' : ''"
            description="Indicadores, evidencias y mejora continua de Ingeniería Informática UNT.">
            @if (config('portal.images.escuela'))
                <x-slot:beforeTitle><x-banner-escuela class="calidad-banner" /></x-slot:beforeTitle>
            @endif
            <x-slot:actions>@include('modules.calidad.partials.period-form')</x-slot:actions>
        </x-page-header>

        <x-notice>
            El avance documental no es acreditación.
            <x-slot:actions>
                <x-calidad.detail title="Avance documental y acreditación" label="Más información">
                    <p>Las cifras muestran la cobertura de catálogos, evidencias y evaluaciones registradas en el sistema. La acreditación la otorgan ICACIT y SINEACE.</p>
                </x-calidad.detail>
            </x-slot:actions>
        </x-notice>

        @if ($databaseReady && $period === null)
            <x-notice class="calidad-notice--warning">
                No hay periodos académicos registrados.
                <x-slot:actions>
                    <x-calidad.detail title="Sin periodos académicos" label="Más información">
                        <p>Las mediciones y evaluaciones se guardan por periodo. Registre uno en <code>core.periodo_academico</code> para empezar a cargar resultados.</p>
                    </x-calidad.detail>
                </x-slot:actions>
            </x-notice>
        @endif

        @include('modules.calidad.partials.home-frameworks')
        @include('modules.calidad.partials.home-metrics')

        <x-notice>
            Estado de carga y validación de los catálogos.
            <x-slot:actions>
                <x-calidad.detail title="Estado de carga y validación" label="Ver catálogos">
                    <p>Qué parte de cada catálogo está cargada y qué sigue pendiente de verificar con la fuente oficial.</p>
                    @forelse ($catalog as $info)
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
            </x-slot:actions>
        </x-notice>

        <div class="calidad-followup">
            <section class="quality-panel" aria-labelledby="recent-title">
                <header class="quality-panel-heading"><h2 id="recent-title">Últimas mediciones</h2></header>
                @forelse ($recent as $row)
                    <article class="quality-indicator-row">
                        <div><span class="quality-code">{{ $row->codigo }}</span><strong>{{ $row->nombre }}</strong><small>{{ $row->periodo }}@if ($row->cohorte) · {{ $row->cohorte }}@endif</small></div>
                        <div class="quality-progress"><span><b>{{ $row->valor === null ? 'Sin valor' : number_format((float) $row->valor, 2).' '.$row->unidad_medida }}</b></span></div>
                        @include('modules.calidad.partials.status', ['pair' => Labels::dataState($row->estado_calidad)])
                    </article>
                @empty
                    <p class="quality-list-empty">Aún no hay mediciones registradas.</p>
                @endforelse
            </section>

            <section class="quality-panel" aria-labelledby="gap-title">
                <header class="quality-panel-heading"><h2 id="gap-title">Brechas</h2></header>
                <x-kpi-strip :items="[
                    ['label' => 'Requisitos', 'value' => $gaps['requirements']],
                    ['label' => 'Por cargar', 'value' => $gaps['open_catalog']],
                ]" />
                <div class="calidad-followup-action"><x-btn :href="route('calidad.gaps')" variant="compact">Ver brechas</x-btn></div>
            </section>

            <section class="quality-panel calidad-normative-notices" aria-labelledby="notice-title">
                <header class="quality-panel-heading"><h2 id="notice-title">Avisos normativos</h2></header>
                <div class="quality-notice-list">
                    @forelse ($notices as $notice)
                        <article>
                            <x-status-pill :tone="$notice['tone']">{{ $notice['tone'] === 'danger' ? 'Falta documento' : 'Por verificar' }}</x-status-pill>
                            <div><strong>{{ $notice['title'] }}</strong></div>
                            <x-calidad.detail :title="$notice['title']" label="Ver detalle" compact><p>{{ $notice['detail'] }}</p></x-calidad.detail>
                        </article>
                    @empty
                        <p class="quality-list-empty">No hay avisos pendientes.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
