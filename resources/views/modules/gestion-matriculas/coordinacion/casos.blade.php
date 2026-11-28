@extends('modules.gestion-matriculas.layout')

@section('title', 'Alumnos no regulares')
@section('page-label', 'Alumnos no regulares')

@section('content')
    <x-page-header title="Alumnos no regulares">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">Seguimiento</span>
        </x-slot:beforeTitle>
        <p>Quienes llevan un curso por segunda o tercera vez. Cambia el estado desde la lista.</p>
    </x-page-header>

    <form class="pm-filters" method="GET" action="{{ route('gestion-matriculas.coordinacion.casos') }}">
        <label class="pm-field"><span>Buscar</span><input type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Código, nombre o curso"></label>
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
        <button class="pm-button" type="submit">Filtrar</button>
    </form>

    <div class="pm-grid">
        <section class="quality-panel" aria-labelledby="lista-titulo">
            <header class="quality-panel-heading"><div><h2 id="lista-titulo">{{ $casos->total() }} caso(s)</h2></div></header>
            <div class="pm-table-wrap">
                <table class="pm-table">
                    <thead><tr><th>Estudiante</th><th>Curso</th><th class="pm-num">Matrícula</th><th>Motivo</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($casos as $caso)
                            <tr>
                                <td><a href="{{ route('gestion-matriculas.coordinacion.bitacora', [$caso->codigo, 'caso' => $caso->id_caso]) }}">{{ $caso->nombre }}</a><small>{{ $caso->codigo }} · {{ $caso->periodo }}</small></td>
                                <td>{{ $caso->curso }}<small>Ciclo {{ $caso->ciclo }}</small></td>
                                <td class="pm-num">{{ $caso->veces }}.ª</td>
                                <td>{{ $caso->motivo }}<small>{{ $caso->entradas }} entrada(s)</small></td>
                                <td>
                                    <form method="POST" action="{{ route('gestion-matriculas.coordinacion.casos.update', $caso->id_caso) }}" class="pm-actions">@csrf @method('PATCH')
                                        <select name="estado" aria-label="Estado de {{ $caso->nombre }}" onchange="this.form.submit()">@foreach ($estados as $e)<option @selected($caso->estado === $e)>{{ $e }}</option>@endforeach</select>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('gestion-matriculas.coordinacion.casos.destroy', $caso->id_caso) }}" onsubmit="return confirm('¿Quitar este caso del seguimiento? También se borra su bitácora.')">@csrf @method('DELETE')
                                        <button class="pm-button is-danger is-small" type="submit">Quitar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="pm-muted">No hay casos con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-list-pagination :page="$casos" label="Casos de matrícula" />
        </section>

        <section class="quality-panel" aria-labelledby="registro-titulo">
            <header class="quality-panel-heading"><div><h2 id="registro-titulo">Registrar alumno</h2><p>Para un caso que la matrícula todavía no muestra.</p></div></header>
            <form class="pm-body pm-form" method="POST" action="{{ route('gestion-matriculas.coordinacion.casos.store') }}">@csrf
                <label class="pm-field"><span>Código universitario</span><input name="codigo" inputmode="numeric" value="{{ old('codigo') }}" required><small>Solo dígitos, de 6 a 12.</small></label>
                <label class="pm-field"><span>Curso</span>
                    <select name="id_curso_plan" required><option value="">Selecciona un curso</option>@foreach ($cursos as $c)<option value="{{ $c->id_curso_plan }}" @selected((int) old('id_curso_plan') === (int) $c->id_curso_plan)>Ciclo {{ $c->ciclo }} · {{ $c->nombre }}</option>@endforeach</select>
                </label>
                <div class="pm-form-row">
                    <label class="pm-field"><span>Matrícula</span><select name="veces"><option value="2" @selected(old('veces') == 2)>Segunda</option><option value="3" @selected(old('veces') == 3)>Tercera</option></select></label>
                    <label class="pm-field"><span>Motivo</span><select name="motivo">@foreach ($motivos as $m)<option @selected(old('motivo', 'Sin definir') === $m)>{{ $m }}</option>@endforeach</select></label>
                </div>
                <button class="pm-button" type="submit">Registrar</button>
            </form>
        </section>
    </div>
@endsection
