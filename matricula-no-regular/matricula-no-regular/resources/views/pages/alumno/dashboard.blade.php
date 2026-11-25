@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
<div class="crumbs">Alumno / Inicio</div>
<div class="page-head">
  <div><h1>Hola, {{ auth()->user()->name }}</h1><p>Resumen de las notas que has registrado.</p></div>
  <a class="btn" href="{{ route('alumno.notas.index') }}"><svg class="i sm"><use href="#i-plus"/></svg>Registrar notas</a>
</div>
<div class="grid g4">
  <div class="card kpi"><div class="lbl">Cursos registrados <svg class="i"><use href="#i-book"/></svg></div><div class="val">{{ $kpi['cursos'] }}</div><div class="sub">Todos los periodos</div></div>
  <div class="card kpi"><div class="lbl">Promedio general <svg class="i"><use href="#i-chart"/></svg></div><div class="val">{{ $kpi['promedio'] === null ? '—' : number_format($kpi['promedio'], 2) }}</div><div class="sub">Promedio simple</div></div>
  <div class="card kpi"><div class="lbl">Aprobados <svg class="i"><use href="#i-check"/></svg></div><div class="val">{{ $kpi['aprobados'] }}</div><div class="sub">Nota ≥ {{ \App\Models\Nota::APROBATORIA }}</div></div>
  <div class="card kpi warn"><div class="lbl">Desaprobados <svg class="i"><use href="#i-alert"/></svg></div><div class="val">{{ $kpi['desaprobados'] }}</div><div class="sub">Nota &lt; {{ \App\Models\Nota::APROBATORIA }}</div></div>
</div>
<div class="card" style="margin-top:18px">
  <div class="card-head"><h2>Últimos registros</h2><a class="btn ghost sm" href="{{ route('alumno.notas.index') }}">Ver todas</a></div>
  @if($recientes->isEmpty())
    <div class="empty-state">Aún no registras notas. Empieza desde «Registrar notas».</div>
  @else
  <div class="tbl-wrap"><table>
    <thead><tr><th>Curso</th><th>Periodo</th><th>Nota</th><th>Condición</th><th>Revisión</th></tr></thead>
    <tbody>@foreach($recientes as $n)
      <tr><td>{{ $n->curso }}</td><td>{{ $n->periodo }}</td><td><b>{{ number_format($n->nota, 2) }}</b></td>
        <td><span class="chip {{ $n->aprobada() ? 'reg' : 'alto' }}">{{ $n->aprobada() ? 'Aprobado' : 'Desaprobado' }}</span></td>
        <td>@include('partials.nota-estado', ['n' => $n])</td></tr>
    @endforeach</tbody>
  </table></div>
  @endif
</div>
@endsection
