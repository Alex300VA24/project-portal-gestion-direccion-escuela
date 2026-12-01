@extends('layouts.cotecu')

@section('title', 'Planes curriculares')
@section('page-label', 'Planes curriculares')

@section('content')
    <div class="quality-page">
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
                                <a class="institutional-primary" href="{{ route('cotecu.planes.archivo', $plan) }}" target="_blank" rel="noopener">Ver</a>
                                <a class="institutional-secondary" href="{{ route('cotecu.planes.archivo', $plan) }}?descarga=1">Descargar</a>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <x-list-pagination :page="$planes" label="Planes curriculares" />
@endsection
