@extends('modules.gestion-matriculas.layout')

@section('title', $seccion->curso)
@section('page-label', $seccion->curso)

@section('content')
    <x-page-header :title="($seccion->curso)">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">{{ $seccion->codigo_curso }} · Sección {{ $seccion->seccion }} · {{ $seccion->periodo }}</span>
        </x-slot:beforeTitle>
        <p>{{ $estudiantes->count() }} estudiante(s) matriculado(s).</p>
        <x-slot:actions>
            <div class="pm-actions">@include('modules.gestion-matriculas.partials.estado', ['valor' => $seccion->acta])<a class="pm-button is-secondary" href="{{ route('gestion-matriculas.profesor.secciones') }}">Mis secciones</a></div>
        </x-slot:actions>
    </x-page-header>

    @if ($componentes->isEmpty())
        <section class="quality-panel">
            <div class="quality-empty">
                <h2>Esta sección no tiene componentes de evaluación</h2>
                <p>Crea los componentes por defecto (práctica calificada 30 %, examen parcial 30 % y examen final 40 %) para empezar a registrar notas.</p>
                <form method="POST" action="{{ route('gestion-matriculas.profesor.componentes', $seccion->id_seccion) }}">@csrf<button class="pm-button" type="submit">Crear componentes</button></form>
            </div>
        </section>
    @else
        <form method="POST" action="{{ route('gestion-matriculas.profesor.guardar', $seccion->id_seccion) }}">@csrf @method('PUT')
            <section class="quality-panel" aria-labelledby="notas-titulo">
                <header class="quality-panel-heading"><div><h2 id="notas-titulo">Notas por componente</h2><p>De 0 a 20. La nota final es el promedio ponderado y se calcula cuando el estudiante tiene todos los componentes.</p></div></header>
                <div class="pm-table-wrap">
                    <table class="pm-table">
                        <thead><tr><th>Estudiante</th>@foreach ($componentes as $c)<th class="pm-num">{{ $c->nombre }} ({{ rtrim(rtrim((string) $c->peso, '0'), '.') }}%)</th>@endforeach<th class="pm-num">Nota final</th></tr></thead>
                        <tbody>
                            @foreach ($estudiantes as $e)
                                <tr>
                                    <td>{{ $e->nombre }}<small>{{ $e->codigo }}</small></td>
                                    @foreach ($componentes as $c)
                                        <td class="pm-num"><input type="number" min="0" max="20" step="0.01" name="notas[{{ $e->id_detalle }}][{{ $c->id_componente }}]" value="{{ old('notas.'.$e->id_detalle.'.'.$c->id_componente, $notas[$e->id_detalle][$c->id_componente] ?? '') }}" aria-label="{{ $c->nombre }} de {{ $e->nombre }}" @disabled($cerrada) style="width: 84px; min-height: 44px; text-align: right"></td>
                                    @endforeach
                                    <td class="pm-num">{{ $e->nota_final !== null ? number_format((float) $e->nota_final, 2) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($cerrada)
                    <div class="pm-body pm-actions"><button class="pm-button" type="submit">Guardar notas</button></div>
                @endunless
            </section>
        </form>

        @unless ($cerrada)
            <form class="pm-mt" method="POST" action="{{ route('gestion-matriculas.profesor.cerrar', $seccion->id_seccion) }}" onsubmit="return confirm('Al cerrar el acta las notas ya no se podrán modificar. ¿Continuar?')">@csrf
                <button class="pm-button is-secondary" type="submit">Cerrar acta</button>
            </form>
        @endunless
    @endif
@endsection
