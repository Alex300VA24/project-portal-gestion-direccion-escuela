@extends('layouts.cotecu')

@section('title', 'Planes curriculares')
@section('page-label', 'Planes curriculares')

@section('content')
    <div class="quality-page" x-data="{ verUrl: null, verTitulo: '' }">
        <x-page-header title="Planes curriculares">
            <p>Planes curriculares de la Escuela de Ingeniería Informática, indicando el año en que entraron en vigencia.</p>
        </x-page-header>

        @if ($porRevisar)
            <div class="quality-alert" role="status">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 17h.01"/></svg>
                <div>
                    <strong>Tienes {{ $porRevisar }} {{ $porRevisar === 1 ? 'plan' : 'planes' }} por revisar · Entra a Revisar planes en el menú lateral</strong>
                </div>
            </div>
        @endif

        @if ($planes->isEmpty())
            <section class="quality-empty">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5"/><path d="M9 10h6M9 14h6M9 18h4"/></svg>
                <h2>Aún no hay planes curriculares</h2>
                <p>Los planes curriculares aprobados aparecerán aquí junto con el año en que entraron en vigencia.</p>
            </section>
        @else
            <ul class="quality-document-list">
                @foreach ($planes as $plan)
                    <li>
                        <span class="quality-document-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/><path d="M9 12h7M9 16h7"/></svg>
                        </span>
                        <div>
                            <h2>{{ $plan->nombre }}</h2>
                            <p>
                                <span class="quality-period">{{ $plan->plan_codigo }}</span>
                            </p>
                        </div>
                        <div class="quality-file-meta">
                            <span class="quality-a11y-actions">
                                <button class="institutional-primary" type="button" @click="verUrl = {{ json_encode(route('cotecu.planes.archivo', $plan)) }}; verTitulo = {{ json_encode($plan->nombre) }}">Ver</button>
                                <a class="institutional-secondary" href="{{ route('cotecu.planes.archivo', $plan) }}?descarga=1">Descargar</a>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Ver: modal con el lector de PDF del archivo. El iframe se
             monta con template x-if: solo carga cuando se pide ver el
             documento y se descarga al cerrar el modal. --}}
        <div class="quality-modal" x-cloak x-show="verUrl !== null" x-transition.opacity @keydown.escape.window="verUrl = null">
            <div class="quality-modal-backdrop" @click="verUrl = null"></div>
            <section class="quality-dialog" role="dialog" aria-modal="true" aria-labelledby="lector-title">
                <header>
                    <div><span class="quality-eyebrow">COTECU</span><h2 id="lector-title" x-text="verTitulo || 'Lector de PDF'">Lector de PDF</h2></div>
                    <button class="quality-icon-button" type="button" @click="verUrl = null" aria-label="Cerrar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <div class="quality-a11y-body">
                    <template x-if="verUrl !== null">
                        <iframe :src="verUrl" width="100%" height="700" frameborder="0" loading="lazy" title="Lector de solo lectura: PDF"></iframe>
                    </template>
                </div>
            </section>
        </div>
    </div>
    <x-list-pagination :page="$planes" label="Planes curriculares" />
@endsection
