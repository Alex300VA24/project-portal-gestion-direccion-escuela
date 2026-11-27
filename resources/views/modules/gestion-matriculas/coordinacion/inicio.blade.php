@extends('modules.gestion-matriculas.layout')

@section('title', 'Inicio')

@section('content')
    <x-page-header title="Matricular no Regular">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">Período {{ $periodo ?? 'sin definir' }}</span>
        </x-slot:beforeTitle>
        <p>Estudiantes que llevan un curso por segunda o tercera vez, y lo que falta hacer con cada uno.</p>
        <x-slot:actions>
            <form method="POST" action="{{ route('gestion-matriculas.coordinacion.casos.detectar') }}">@csrf
                <button class="pm-button is-secondary" type="submit">Detectar casos en la matrícula</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <section class="quality-summary" aria-label="Resumen del período">
        <div class="quality-score" style="--score: {{ $resumen['total'] > 0 ? round($resumen['regularizados'] / $resumen['total'] * 100) : 0 }}" title="Casos regularizados sobre el total"><div><strong>{{ $resumen['total'] }}</strong><span>alumnos no regulares</span></div></div>
        <dl class="quality-summary-facts">
            <div><dt>Riesgo alto</dt><dd>{{ $resumen['riesgo'] }}</dd></div>
            <div><dt>Sin contacto</dt><dd>{{ $resumen['sin_contacto'] }}</dd></div>
            <div><dt>Regularizados</dt><dd>{{ $resumen['regularizados'] }}</dd></div>
        </dl>
        <a class="quality-primary-action" href="{{ route('gestion-matriculas.coordinacion.casos') }}">Ver alumnos<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    </section>

    <div class="quality-dashboard-grid">
        <div class="pm-stack">
            <section class="quality-panel" aria-labelledby="alertas-titulo">
                <header class="quality-panel-heading"><div><h2 id="alertas-titulo">Alertas</h2><p>Casos sin seguimiento, sin contacto o con una revisión próxima.</p></div></header>
                @forelse ($alertas as $alerta)
                    <div class="pm-course">
                        <div>
                            <strong>{{ $alerta['titulo'] }}</strong>
                            <small>{{ $alerta['detalle'] }}</small>
                            <div class="pm-meta">@include('modules.gestion-matriculas.partials.estado', ['valor' => $alerta['prioridad']])<span class="pm-chip">{{ $alerta['codigo'] }}</span></div>
                        </div>
                        <div class="pm-actions">
                            <a class="pm-button is-secondary is-small" href="{{ route('gestion-matriculas.coordinacion.bitacora', $alerta['codigo']) }}">Abrir bitácora</a>
                            <form method="POST" action="{{ route('gestion-matriculas.coordinacion.alertas.descartar', $alerta['clave']) }}">@csrf<button class="pm-button is-secondary is-small" type="submit">Descartar</button></form>
                        </div>
                    </div>
                @empty
                    <div class="pm-body pm-muted">No hay alertas pendientes.</div>
                @endforelse
            </section>

            <section class="quality-panel" aria-labelledby="prioritarios-titulo">
                <header class="quality-panel-heading"><div><h2 id="prioritarios-titulo">Casos prioritarios</h2><p>En riesgo alto o sin contacto.</p></div><a href="{{ route('gestion-matriculas.coordinacion.casos', ['estado' => 'Riesgo alto']) }}">Ver todos</a></header>
                <div class="pm-table-wrap">
                    <table class="pm-table">
                        <thead><tr><th>Estudiante</th><th>Curso</th><th class="pm-num">Matrícula</th><th>Estado</th></tr></thead>
                        <tbody>
                            @forelse ($prioritarios as $caso)
                                <tr>
                                    <td><a href="{{ route('gestion-matriculas.coordinacion.bitacora', $caso->codigo) }}">{{ $caso->nombre }}</a><small>{{ $caso->codigo }}</small></td>
                                    <td>{{ $caso->curso }}<small>Ciclo {{ $caso->ciclo }}</small></td>
                                    <td class="pm-num">{{ $caso->veces }}.ª</td>
                                    <td>@include('modules.gestion-matriculas.partials.estado', ['valor' => $caso->estado])</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="pm-muted">No hay casos prioritarios.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <aside class="quality-side-stack">
            <section class="quality-panel" aria-labelledby="cursos-titulo">
                <header class="quality-panel-heading"><div><h2 id="cursos-titulo">Cursos con más casos</h2></div><a href="{{ route('gestion-matriculas.coordinacion.reportes') }}">Reporte</a></header>
                @forelse ($porCurso as $curso)
                    <div class="pm-course">
                        <div><strong>{{ $curso['curso'] }}</strong><small>Ciclo {{ $curso['ciclo'] }} · {{ $curso['regularizados'] }} regularizado(s)</small></div>
                        <span class="pm-code">{{ $curso['casos'] }} · {{ $curso['indice'] }}%</span>
                    </div>
                @empty
                    <div class="pm-body pm-muted">Todavía no hay casos en el período.</div>
                @endforelse
            </section>
        </aside>
    </div>
@endsection
