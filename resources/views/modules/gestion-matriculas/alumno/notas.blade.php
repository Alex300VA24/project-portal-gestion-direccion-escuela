@extends('modules.gestion-matriculas.layout')

@section('title', 'Mis notas')
@section('page-label', 'Mis notas')

@section('content')
    <x-page-header title="Mis notas">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">Estudiante</span>
        </x-slot:beforeTitle>
        <p>Tus notas por componente, la nota final de cada curso y tu asistencia.</p>
    </x-page-header>

    @foreach ($casos as $caso)
        <div class="pm-flash is-warning" role="status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 17h.01"/></svg><div><strong>{{ $caso->curso }}: matrícula n.º {{ $caso->veces }}</strong>Llevas este curso por {{ $caso->veces === 2 ? 'segunda' : 'tercera' }} vez en {{ $caso->periodo }}. Consulta con la dirección de escuela cualquier duda sobre tu seguimiento.</div></div>
    @endforeach

    @forelse ($periodos as $periodo => $cursos)
        <section class="quality-panel pm-mt" aria-labelledby="p-{{ $loop->index }}">
            <header class="quality-panel-heading"><div><h2 id="p-{{ $loop->index }}">Período {{ $periodo }}</h2></div></header>
            <div class="pm-table-wrap">
                <table class="pm-table">
                    <thead><tr><th>Curso</th><th>Componentes</th><th class="pm-num">Nota final</th><th>Condición</th><th class="pm-num">Inasistencia</th></tr></thead>
                    <tbody>
                        @foreach ($cursos as $c)
                            <tr>
                                <td>{{ $c->curso }}<small>{{ $c->codigo_curso }} · Sección {{ $c->seccion }} · {{ rtrim(rtrim((string) $c->creditos, '0'), '.') }} créditos</small></td>
                                <td>@forelse ($c->componentes as $n){{ $n->nombre }}: <strong>{{ number_format((float) $n->valor, 2) }}</strong><br>@empty<span class="pm-muted">Sin notas todavía</span>@endforelse</td>
                                <td class="pm-num">{{ $c->nota_final !== null ? number_format((float) $c->nota_final, 2) : '—' }}</td>
                                <td>@include('modules.gestion-matriculas.partials.estado', ['valor' => $c->condicion])</td>
                                <td class="pm-num">{{ $c->clases > 0 ? $c->inasistencia.'%' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <section class="quality-panel"><div class="quality-empty"><h2>Todavía no tienes matrículas</h2><p>Cuando te matricules en un curso, aparecerá aquí.</p></div></section>
    @endforelse
@endsection
