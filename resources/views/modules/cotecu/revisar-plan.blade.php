@extends('layouts.cotecu')

@section('title', 'Revisar plan')
@section('page-label', 'Revisar planes')

@push('styles')
    <style>
        .institution-content:has(> .cotecu-plan-review) {
            display: flex;
            flex-direction: column;
            block-size: 100%;
        }

        .quality-page.cotecu-plan-review:has(.quality-improvement-grid) {
            flex: 1 1 0;
            min-height: 640px;
            max-height: none;
        }

        .cotecu-plan-review > .institution-page-header {
            flex: none;
        }

        .cotecu-plan-review .quality-improvement-grid > article:first-child {
            overflow: hidden;
        }

        .cotecu-plan-review iframe {
            display: block;
            flex: 1 1 0;
            width: 100%;
            height: 100%;
            min-height: 0;
            border: 0;
        }

        @media (max-width: 760px) {
            .institution-content:has(> .cotecu-plan-review) {
                display: block;
                block-size: auto;
            }

            .quality-page.cotecu-plan-review:has(.quality-improvement-grid) {
                min-height: 0;
            }

            .cotecu-plan-review .quality-improvement-grid {
                grid-auto-rows: auto;
            }

            .cotecu-plan-review iframe {
                flex: none;
                height: 65dvh;
                min-height: 420px;
            }
        }
    </style>
@endpush

@section('content')
    <div class="quality-page cotecu-plan-review">
        <x-page-header title="Revisar plan curricular">
            <p>
                <span class="quality-period">{{ $revision->plan_codigo ?? '—' }}</span>
                {{ $revision->nombre ?? '' }} · Versión {{ $revision->version ?? '—' }} · Año {{ $revision->plan_anio ?? '—' }}
            </p>
            <x-slot:actions>
                <div class="quality-period-form">
                    @if ($cerrada)
                        @if ($revision->estado_final === 'Validado')
                            <span class="quality-status is-success">Revisión: {{ $revision->estado_final }}</span>
                        @else
                            <span class="quality-status is-danger">Revisión: {{ $revision->estado_final }}</span>
                        @endif
                    @endif
                    <a class="quality-open-link" href="{{ route('cotecu.planes.revisiones') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg>
                        Volver al listado
                    </a>
                </div>
            </x-slot:actions>
        </x-page-header>

        @if ($errors->any())
            <div class="quality-alert" role="alert">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 17h.01"/></svg>
                <div>
                    <strong>No se pudo cerrar la revisión</strong>
                    <span>{{ $errors->first() }}</span>
                </div>
            </div>
        @endif

        <div class="quality-panel">
            <div class="quality-improvement-grid">
                <article>
                    <h2 class="quality-eyebrow">Documento PDF</h2>
                    {{-- Lector de solo lectura del plan en revisión: el
                         iframe apunta a la ruta protegida del módulo,
                         con la misma sesión y permisos de esta pantalla. --}}
                    <iframe src="{{ route('cotecu.planes.archivo', $revision->plan_curricular_id) }}"
                            width="100%" height="700" frameborder="0" loading="lazy"
                            title="Lector de solo lectura: {{ $revision->nombre ?? '' }} v{{ $revision->version ?? '—' }}"></iframe>
                </article>

                <article>
                    <h2 class="quality-eyebrow">Lista de cotejo</h2>
                    <p>Marca lo que sí se cumple. Lo que no, déjalo sin marcar: un solo ítem sin marcar deja el plan Observado.</p>

                    @if ($items->isNotEmpty())
                        <form method="POST" action="{{ route('cotecu.planes.revisiones.store', $revision->id) }}">
                            @csrf
                            @php($seccionPintada = null)
                            @foreach ($items as $item)
                                @if (($item->seccion ?? null) !== null && $item->seccion !== $seccionPintada)
                                    @php($seccionPintada = $item->seccion)
                                    <div class="quality-panel-heading"><h2>{{ $item->seccion }}</h2></div>
                                @endif
                                @php($resultado = $resultados->get($item->id))
                                @php($cumpleInicial = old("items.{$item->id}.cumple", $resultado?->cumple ?? false))
                                <div class="quality-a11y-row">
                                    <label>
                                        <input type="hidden" name="items[{{ $item->id }}][cumple]" value="0">
                                        <input type="checkbox"
                                               name="items[{{ $item->id }}][cumple]"
                                               value="1"
                                               @checked($cumpleInicial)
                                               @disabled($cerrada)>
                                        <span>{{ $item->descripcion }}</span>
                                    </label>
                                    {{-- El director de escuela quitó las observaciones por ítem:
                                         los ítems son suficientemente claros y nunca hizo falta
                                         una observación textual. Para restaurar el cuadro hay
                                         que descomentar el template de abajo y volver a poner
                                         Rule::requiredIf($incumple) con su mensaje .required en
                                         CotecuController::storeRevisionPlan. --}}
                                    {{-- TEMPLATE — cuadro de observación por ítem:
                                        <textarea name="items[{{ $item->id }}][observacion]"
                                                  rows="2"
                                                  placeholder="Observación si no se cumple…"
                                                  @disabled($cerrada)>{{ old("items.{$item->id}.observacion", $resultado?->observacion_item ?? '') }}</textarea>
                                    --}}
                                </div>
                            @endforeach

                            <div class="quality-a11y-actions">
                                @unless ($cerrada)
                                    <button class="institutional-primary" type="submit">Guardar y cerrar revisión</button>
                                @endunless
                                <a class="quality-open-link" href="{{ route('cotecu.planes.revisiones') }}">Cancelar</a>
                            </div>
                        </form>
                    @else
                        <p class="quality-list-empty">Esta lista de cotejo no tiene ítems registrados.</p>
                    @endif
                </article>
            </div>
        </div>
    </div>
@endsection
