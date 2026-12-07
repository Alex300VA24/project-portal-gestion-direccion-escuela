@extends('modules.gestion-matriculas.layout')

@section('title', 'Reportes')
@section('page-label', 'Reportes')

@section('content')
    <x-page-header title="Reportes">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">{{ $escuela }}</span>
        </x-slot:beforeTitle>
        <p>Período: {{ $periodo }}. Generado el {{ $generado }}.</p>
        <x-slot:actions>
            <div class="pm-actions">
                <a class="pm-button is-secondary" href="{{ route('gestion-matriculas.coordinacion.reportes.exportar', ['formato' => 'pdf', ...array_filter($filtros, fn ($v) => $v !== null && $v !== '')]) }}">Descargar PDF</a>
                <a class="pm-button" href="{{ route('gestion-matriculas.coordinacion.reportes.exportar', ['formato' => 'excel', ...array_filter($filtros, fn ($v) => $v !== null && $v !== '')]) }}">Descargar Excel</a>
            </div>
        </x-slot:actions>
    </x-page-header>

    <form class="pm-filters" method="GET" action="{{ route('gestion-matriculas.coordinacion.reportes') }}">
        <label class="pm-field"><span>Período</span>
            <select name="periodo"><option value="0">Todos</option>@foreach ($periodos as $p)<option value="{{ $p->id_periodo }}" @selected((int) $filtros['periodo'] === (int) $p->id_periodo)>{{ $p->codigo }}</option>@endforeach</select>
        </label>
        <label class="pm-field"><span>Estado</span>
            <select name="estado"><option value="">Todos</option>@foreach ($estados as $e)<option @selected($filtros['estado'] === $e)>{{ $e }}</option>@endforeach</select>
        </label>
        <label class="pm-field"><span>Curso</span>
            <select name="curso"><option value="">Todos</option>@foreach ($cursos as $c)<option value="{{ $c->id_curso_plan }}" @selected((int) $filtros['curso'] === (int) $c->id_curso_plan)>{{ $c->nombre }}</option>@endforeach</select>
        </label>
        <label class="pm-field"><span>Matrícula</span>
            <select name="veces"><option value="">Todas</option><option value="2" @selected($filtros['veces'] === 2)>Segunda</option><option value="3" @selected($filtros['veces'] === 3)>Tercera</option></select>
        </label>
        <button class="pm-button" type="submit">Aplicar</button>
    </form>

    <dl class="pm-facts">
        <div><dt>Casos</dt><dd>{{ $resumen['total'] }}</dd></div>
        <div><dt>Riesgo alto</dt><dd>{{ $resumen['riesgo'] }}</dd></div>
        <div><dt>En seguimiento</dt><dd>{{ $resumen['seguimiento'] }}</dd></div>
        <div><dt>Sin contacto</dt><dd>{{ $resumen['sin_contacto'] }}</dd></div>
        <div><dt>Regularizados</dt><dd>{{ $resumen['regularizados'] }}</dd></div>
        <div><dt>Tercera matrícula o más</dt><dd>{{ $resumen['tercera'] }}</dd></div>
    </dl>

    <div class="pm-grid">
        <section class="quality-panel" aria-labelledby="listado-titulo">
            <header class="quality-panel-heading"><div><h2 id="listado-titulo">Listado</h2></div></header>
            <div class="pm-table-wrap">
                <table class="pm-table">
                    <thead><tr><th>Código</th><th>Estudiante</th><th>Curso</th><th class="pm-num">Matrícula</th><th>Estado</th></tr></thead>
                    <tbody>
                        @forelse ($casos as $c)
                            <tr><td class="pm-code">{{ $c->codigo }}</td><td>{{ $c->nombre }}</td><td>{{ $c->curso }}<small>{{ $c->periodo }}</small></td><td class="pm-num">{{ $c->veces }}.ª</td><td>@include('modules.gestion-matriculas.partials.estado', ['valor' => $c->estado])</td></tr>
                        @empty
                            <tr><td colspan="5" class="pm-muted">No hay casos con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="quality-panel" aria-labelledby="curso-titulo">
            <header class="quality-panel-heading"><div><h2 id="curso-titulo">Casos por curso</h2></div></header>
            @forelse ($porCurso as $c)
                <div class="pm-course">
                    <div><strong>{{ $c['curso'] }}</strong><small>Ciclo {{ $c['ciclo'] }} · {{ $c['regularizados'] }} regularizado(s)</small>
                        <div class="pm-meter" role="img" aria-label="{{ $c['indice'] }}% de los casos"><i style="width: {{ min(100, $c['indice']) }}%"></i></div></div>
                    <span class="pm-code">{{ $c['casos'] }} · {{ $c['indice'] }}%</span>
                </div>
            @empty
                <div class="pm-body pm-muted">Sin datos.</div>
            @endforelse
        </section>
    </div>
@endsection
