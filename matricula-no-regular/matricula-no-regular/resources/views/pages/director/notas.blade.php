@extends('layouts.app')
@section('title', 'Notas de estudiantes')
@section('content')
<div class="crumbs">Gestión académica / Notas de estudiantes</div>
<div class="page-head"><div><h1>Notas de estudiantes</h1><p>Consulta de solo lectura de las notas registradas por los alumnos. Filtra por alumno, curso, periodo o estado de revisión.</p></div></div>

<div class="grid g3">
  <div class="card kpi"><div class="lbl">Registros <svg class="i"><use href="#i-table"/></svg></div><div class="val">{{ $stats['registros'] }}</div><div class="sub">Según los filtros aplicados</div></div>
  <div class="card kpi"><div class="lbl">Promedio <svg class="i"><use href="#i-chart"/></svg></div><div class="val">{{ $stats['promedio'] === null ? '—' : number_format($stats['promedio'], 2) }}</div><div class="sub">Promedio simple</div></div>
  <div class="card kpi"><div class="lbl">Aprobados <svg class="i"><use href="#i-check"/></svg></div><div class="val">{{ $stats['aprobados'] }}</div><div class="sub">{{ $stats['registros'] - $stats['aprobados'] }} desaprobados · aprobatoria ≥ {{ \App\Models\Nota::APROBATORIA }}</div></div>
</div>

<div class="card" style="margin-top:18px">
  <form method="GET" action="{{ route('director.notas') }}" class="filters">
    <div class="f grow"><label for="alumno">Alumno</label>
      <select id="alumno" name="alumno"><option value="">Todos</option>
        @foreach($alumnos as $a)<option value="{{ $a->id }}" @selected((string)($f['alumno'] ?? '') === (string)$a->id)>{{ $a->name }}</option>@endforeach
      </select></div>
    <div class="f grow"><label for="curso">Curso</label>
      <select id="curso" name="curso"><option value="">Todos</option>
        @foreach($cursos as $c)<option @selected(($f['curso'] ?? '') === $c)>{{ $c }}</option>@endforeach
      </select></div>
    <div class="f"><label for="periodo">Periodo</label>
      <select id="periodo" name="periodo"><option value="">Todos</option>
        @foreach($periodos as $p)<option @selected(($f['periodo'] ?? '') === $p)>{{ $p }}</option>@endforeach
      </select></div>
    <div class="f"><label for="estado">Revisión</label>
      <select id="estado" name="estado"><option value="">Todas</option>
        @foreach(\App\Models\Nota::ESTADOS as $e)<option value="{{ $e }}" @selected(($f['estado'] ?? '') === $e)>{{ ucfirst($e) }}</option>@endforeach
      </select></div>
    <div style="display:flex;gap:8px"><button class="btn">Filtrar</button><a class="btn ghost" href="{{ route('director.notas') }}">Limpiar</a></div>
  </form>
  @if($notas->isEmpty())
    <div class="empty-state">No hay notas que coincidan con los filtros.</div>
  @else
  <div class="tbl-wrap"><table>
    <thead><tr><th>Alumno</th><th>Curso</th><th>Periodo</th><th>Nota</th><th>Condición</th><th>Revisión</th><th>Registrada</th></tr></thead>
    <tbody>@foreach($notas as $n)
      <tr>
        <td><div class="person"><span class="avatar">{{ mb_substr($n->alumno->name, 0, 1) }}</span><div><b>{{ $n->alumno->name }}</b><span>{{ $n->alumno->email }}</span></div></div></td>
        <td>{{ $n->curso }}@if($n->ciclo)<div class="small muted">Ciclo {{ $n->ciclo }}</div>@endif</td>
        <td>{{ $n->periodo }}</td>
        <td><b>{{ number_format($n->nota, 2) }}</b></td>
        <td><span class="chip {{ $n->aprobada() ? 'reg' : 'alto' }}">{{ $n->aprobada() ? 'Aprobado' : 'Desaprobado' }}</span></td>
        <td>@include('partials.nota-estado', ['n' => $n])@if($n->revisor)<div class="small muted">{{ $n->revisor->name }}</div>@endif</td>
        <td class="nowrap muted small">{{ $n->updated_at->translatedFormat('d M Y') }}</td>
      </tr>
    @endforeach</tbody>
  </table></div>
  @if($notas->hasPages())
  <div style="padding:14px 22px;display:flex;justify-content:space-between;align-items:center;gap:12px">
    <span class="muted small">Página {{ $notas->currentPage() }} de {{ $notas->lastPage() }} · {{ $notas->total() }} registros</span>
    <span style="display:flex;gap:8px">
      @if($notas->onFirstPage())<span class="btn ghost sm" style="opacity:.5">Anterior</span>@else<a class="btn ghost sm" href="{{ $notas->previousPageUrl() }}">Anterior</a>@endif
      @if($notas->hasMorePages())<a class="btn ghost sm" href="{{ $notas->nextPageUrl() }}">Siguiente</a>@else<span class="btn ghost sm" style="opacity:.5">Siguiente</span>@endif
    </span>
  </div>
  @endif
  @endif
</div>
@endsection
