@extends('layouts.cotecu')

@section('title', 'Planes curriculares')
@section('page-label', 'Planes curriculares')

@section('content')
    <div class="quality-page" x-data="{ subirOpen: {{ $errors->any() ? 'true' : 'false' }}, verUrl: null, verTitulo: '' }">
        <x-page-header title="Planes curriculares">
            <p>Planes curriculares de la Escuela de Ingeniería Informática, indicando el año en que entraron en vigencia.</p>
            <x-slot:actions>
                @if (auth()->user()?->can('cotecu.plan.upload') && auth()->user()?->hasRole('director_escuela'))
                    <button class="institutional-primary cotecu-subir" type="button" @click="subirOpen = true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
                        Subir Plan Curricular
                    </button>
                @endif
            </x-slot:actions>
        </x-page-header>

        @if (session('exito'))
            <div class="quality-alert" role="status">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
                <div>
                    <strong>{{ session('exito') }}</strong>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="quality-alert" role="alert">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 17h.01"/></svg>
                <div>
                    <strong>No se pudo agregar el plan curricular</strong>
                    <span>{{ $errors->first() }}@if ($errors->count() > 1) (y {{ $errors->count() - 1 }} más.)@endif</span>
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
                                <span class="quality-period">{{ $plan->anio ?? '—' }} · {{ $plan->plan_codigo }}</span>
                            </p>
                        </div>
                        <div class="quality-file-meta">
                            <span class="quality-a11y-actions">
                                {{-- Auditar abre la malla curricular
                                     (mallas/<año>.html) como pantalla
                                     propia, conservando los breadcrumbs
                                     dentro del layout del módulo;
                                     solo director de escuela y
                                     secretaría. --}}
                                @if (auth()->user()?->hasAnyRole(['director_escuela', 'secretaria']))
                                    <a class="institutional-primary" href="{{ route('cotecu.planes.auditar', $plan) }}">Auditar</a>
                                @endif
                                {{-- Para el profesor el botón primario
                                     es Ver PDF (no ve Auditar). --}}
                                <button class="{{ auth()->user()?->hasRole('profesor') ? 'institutional-primary' : 'institutional-secondary' }}" type="button" @click="verUrl = {{ json_encode(route('cotecu.planes.archivo', $plan)) }}; verTitulo = {{ json_encode($plan->nombre) }}">Ver PDF</button>
                                <a class="institutional-secondary" href="{{ route('cotecu.planes.archivo', $plan) }}?descarga=1">Descargar</a>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Subir plan: título fijo con el año embebido (único campo
             del formulario); el director captura el año y adjunta el PDF. --}}
        <div class="quality-modal" x-cloak x-show="subirOpen" x-transition.opacity @keydown.escape.window="subirOpen = false">
            <div class="quality-modal-backdrop" @click="subirOpen = false"></div>
            <section class="quality-dialog" role="dialog" aria-modal="true" aria-labelledby="agregar-plan-title">
                <header>
                    <div><span class="quality-eyebrow">COTECU</span><h2 id="agregar-plan-title">Subir Plan Curricular</h2></div>
                    <button class="quality-icon-button" type="button" @click="subirOpen = false" aria-label="Cerrar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <form method="POST" action="{{ route('cotecu.planes.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="quality-a11y-body">
                        <div class="quality-a11y-row">
                            <div>
                                <strong>Nombre del plan</strong>
                                <small>Fijo para toda la Escuela de Ingeniería Informática; solo se ingresa el año</small>
                                <strong style="font-weight: 700; margin-top: 8px;">Plan Curricular de Ingeniería Informática
                                    <input type="number" name="anio" min="1900" max="2100" step="1" required
                                        value="{{ old('anio', now()->year) }}" placeholder="####"
                                        aria-label="Año de vigencia del plan"
                                        style="inline-size: 10ch; text-align: center; margin-inline-start: .35rem; padding: .2rem .35rem; border: 1px solid var(--unt-borde, #c9cdd6); border-radius: 4px; font: inherit;">
                                </strong>
                            </div>
                        </div>
                        <div class="quality-a11y-row">
                            <div><strong>Archivo PDF</strong></div>
                            <span class="quality-search">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/></svg>
                                <input type="file" name="archivo" accept="application/pdf" required aria-describedby="aviso-archivo-agregar">
                            </span>
                        </div>
                        <div class="quality-a11y-row">
                            <div>
                                <small id="aviso-archivo-agregar">Archivo en PDF, máximo 10 MB.</small>
                            </div>
                        </div>
                        <div class="quality-a11y-actions">
                            <button class="institutional-primary" type="submit">Guardar plan curricular</button>
                            <button class="quality-reset" type="button" @click="subirOpen = false">Cancelar</button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        {{-- Ver PDF: modal lector a casi toda la pantalla (alto
             calc(100dvh - 24px), ancho hasta 1200px). El iframe se
             monta con template x-if: solo carga cuando se pide ver el
             documento y se descarga al cerrar el modal. --}}
        <div class="quality-modal" x-cloak x-show="verUrl !== null" x-transition.opacity @keydown.escape.window="verUrl = null">
            <div class="quality-modal-backdrop" @click="verUrl = null"></div>
            <section class="quality-dialog" role="dialog" aria-modal="true" aria-labelledby="lector-title"
                style="inline-size: min(100%, 1200px); block-size: calc(100dvh - 24px); display: flex; flex-direction: column; overflow: hidden;">
                <header>
                    <div><span class="quality-eyebrow">COTECU</span><h2 id="lector-title" x-text="verTitulo || 'Lector de PDF'">Lector de PDF</h2></div>
                    <button class="quality-icon-button" type="button" @click="verUrl = null" aria-label="Cerrar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <div class="quality-a11y-body" style="flex: 1; min-height: 0; display: block; overflow: auto;">
                    <template x-if="verUrl !== null">
                        <iframe :src="verUrl" style="display: block; width: 100%; height: 100%; min-height: 60vh; border: 0;" loading="lazy" title="Lector de solo lectura: PDF"></iframe>
                    </template>
                </div>
            </section>
        </div>
    </div>
    <x-list-pagination :page="$planes" label="Planes curriculares" />
@endsection
