@extends('modules.gestion-matriculas.layout')

@section('title', 'Mis secciones')
@section('page-label', 'Mis secciones')

@section('content')
    <header class="quality-page-heading">
        <div><span class="quality-eyebrow">Docente</span><h1>Mis secciones</h1><p>Registra las notas de cada componente de evaluación y cierra el acta al terminar.</p></div>
    </header>

    <section class="quality-panel" aria-labelledby="secciones-titulo">
        <header class="quality-panel-heading"><div><h2 id="secciones-titulo">{{ $secciones->count() }} sección(es) a tu cargo</h2></div></header>
        @forelse ($secciones as $s)
            <div class="pm-course">
                <div>
                    <strong><a href="{{ route('gestion-matriculas.profesor.seccion', $s->id_seccion) }}">{{ $s->curso }}</a></strong>
                    <small>{{ $s->codigo_curso }} · Sección {{ $s->seccion }} · {{ $s->periodo }} · {{ $s->estudiantes }} estudiante(s)</small>
                </div>
                <div>@include('modules.gestion-matriculas.partials.estado', ['valor' => $s->acta])</div>
            </div>
        @empty
            <div class="pm-body pm-muted">No tienes secciones asignadas.</div>
        @endforelse
    </section>
@endsection
