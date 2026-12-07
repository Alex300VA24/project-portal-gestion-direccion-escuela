@extends('modules.gestion-matriculas.layout')

@section('title', 'Notas de estudiantes')
@section('page-label', 'Notas de estudiantes')

@section('content')
    <x-page-header title="Notas de estudiantes">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">Solo lectura</span>
        </x-slot:beforeTitle>
        <p>Notas finales por curso. Aprobatoria desde {{ $notaMinima }}. Solo el docente califica; la dirección puede reabrir un acta cerrada.</p>
    </x-page-header>

    <form class="pm-filters" method="GET" action="{{ route('gestion-matriculas.coordinacion.notas') }}">
        <label class="pm-field"><span>Buscar</span><input type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Código o nombre"></label>
        <label class="pm-field"><span>Período</span>
            <select name="periodo"><option value="0">Todos</option>@foreach ($periodos as $p)<option value="{{ $p->id_periodo }}" @selected((int) $filtros['periodo'] === (int) $p->id_periodo)>{{ $p->codigo }}</option>@endforeach</select>
        </label>
        <label class="pm-field"><span>Curso</span>
            <select name="curso"><option value="">Todos</option>@foreach ($cursos as $c)<option value="{{ $c->id_curso_plan }}" @selected((int) $filtros['curso'] === (int) $c->id_curso_plan)>{{ $c->nombre }}</option>@endforeach</select>
        </label>
        <label class="pm-field"><span>Condición</span>
            <select name="condicion"><option value="">Todas</option>@foreach (['Aprobado', 'Desaprobado', 'En curso'] as $c)<option @selected($filtros['condicion'] === $c)>{{ $c }}</option>@endforeach</select>
        </label>
        <button class="pm-button" type="submit">Filtrar</button>
    </form>

    <section class="quality-panel" aria-labelledby="notas-titulo">
        <header class="quality-panel-heading"><div><h2 id="notas-titulo">{{ $notas->total() }} registro(s)</h2></div></header>
        <div class="pm-table-wrap">
            <table class="pm-table">
                <thead><tr><th>Estudiante</th><th>Curso</th><th>Período</th><th class="pm-num">Nota final</th><th>Condición</th><th>Acta</th></tr></thead>
                <tbody>
                    @forelse ($notas as $n)
                        @php $condicion = $n->nota_final === null ? 'En curso' : ((float) $n->nota_final >= $notaMinima ? 'Aprobado' : 'Desaprobado'); @endphp
                        <tr>
                            <td>{{ $n->nombre }}<small>{{ $n->codigo }}</small></td>
                            <td>{{ $n->curso }}<small>Sección {{ $n->seccion }}</small></td>
                            <td>{{ $n->periodo }}</td>
                            <td class="pm-num">{{ $n->nota_final !== null ? number_format((float) $n->nota_final, 2) : '—' }}</td>
                            <td>@include('modules.gestion-matriculas.partials.estado', ['valor' => $condicion])</td>
                            <td>
                                @include('modules.gestion-matriculas.partials.estado', ['valor' => $n->acta])
                                @if ($n->acta === 'Cerrada')
                                    <form method="POST" action="{{ route('gestion-matriculas.coordinacion.notas.reabrir', $n->id_seccion) }}" onsubmit="return confirm('¿Reabrir el acta de esta sección?')">@csrf<button class="pm-button is-secondary is-small" type="submit">Reabrir</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="pm-muted">No hay notas con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($notas->hasPages())<div class="pm-pagination"><span>Página {{ $notas->currentPage() }} de {{ $notas->lastPage() }}</span><span class="pm-actions">@if ($notas->previousPageUrl())<a class="pm-button is-secondary is-small" href="{{ $notas->previousPageUrl() }}">Anterior</a>@endif @if ($notas->nextPageUrl())<a class="pm-button is-secondary is-small" href="{{ $notas->nextPageUrl() }}">Siguiente</a>@endif</span></div>@endif
    </section>
@endsection
