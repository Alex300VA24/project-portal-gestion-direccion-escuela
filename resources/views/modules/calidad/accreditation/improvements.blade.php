@extends('layouts.calidad')

@section('title', 'Mejora continua')
@section('page-label', 'Mejora continua')

@section('content')
    <div class="quality-page">
        <header class="quality-page-heading">
            <div><h1>Mejora continua</h1><p>Planes y acciones de mejora derivados de indicadores y requisitos, con su avance.</p></div>
        </header>

        <section class="quality-panel quality-repository" aria-labelledby="plans-title">
            <header><div><h2 id="plans-title">Planes de mejora</h2><small>{{ $plans->count() }} registrados</small></div></header>
            <div class="quality-improvement-grid">
                @forelse ($plans as $plan)
                    <article>
                        <header><span class="quality-code">{{ $plan['origin_code'] }}</span><span class="quality-status is-neutral">{{ $plan['status'] }}</span></header>
                        <h2>{{ $plan['title'] }}</h2>
                        <p>{{ $plan['description'] }}</p>
                        <div class="quality-plan-progress"><span><strong>{{ number_format($plan['progress'], 0) }}%</strong><small>{{ $plan['action_count'] }} acciones</small></span><div><i style="width: {{ $plan['progress'] }}%"></i></div></div>
                        <footer><span>Periodo {{ $plan['period_code'] }}</span><span>{{ $plan['starts_at'] }} → {{ $plan['ends_at'] ?? 'sin fecha de cierre' }}</span></footer>
                    </article>
                @empty
                    <div class="quality-empty"><h3>Sin planes de mejora</h3><p>Aún no se registraron planes. Cuando una brecha o un indicador deficiente genere uno, aparecerá aquí con su avance y la verificación de eficacia.</p></div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
