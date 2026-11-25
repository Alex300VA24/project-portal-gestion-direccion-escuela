@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
<div class="crumbs">Profesor / Inicio</div>
<div class="page-head">
  <div><h1>Panel del profesor</h1><p>Revisa y valida las notas que registran los alumnos en tus cursos.</p></div>
  <a class="btn" href="{{ route('profesor.notas.index') }}"><svg class="i sm"><use href="#i-book"/></svg>Revisar notas</a>
</div>
<div class="grid g4">
  <div class="card kpi"><div class="lbl">Cursos asignados <svg class="i"><use href="#i-book"/></svg></div><div class="val">{{ $kpi['cursos'] }}</div><div class="sub">Cursos que revisas</div></div>
  <div class="card kpi warn"><div class="lbl">Pendientes <svg class="i"><use href="#i-clock"/></svg></div><div class="val">{{ $kpi['pendientes'] }}</div><div class="sub">Por revisar</div></div>
  <div class="card kpi"><div class="lbl">Validadas <svg class="i"><use href="#i-check"/></svg></div><div class="val">{{ $kpi['validadas'] }}</div><div class="sub">Confirmadas</div></div>
  <div class="card kpi"><div class="lbl">Observadas <svg class="i"><use href="#i-alert"/></svg></div><div class="val">{{ $kpi['observadas'] }}</div><div class="sub">Esperan corrección</div></div>
</div>
<div class="card" style="margin-top:18px">
  <div class="card-head"><h2>Pendientes de revisión</h2><a class="btn ghost sm" href="{{ route('profesor.notas.index', ['estado' => 'pendiente']) }}">Ver todas</a></div>
  @if($pendientes->isEmpty())
    <div class="empty-state">No hay notas pendientes de revisión.</div>
  @else
  <div class="tbl-wrap"><table>
    <thead><tr><th>Alumno</th><th>Curso</th><th>Periodo</th><th>Nota</th></tr></thead>
    <tbody>@foreach($pendientes as $n)
      <tr><td>{{ $n->alumno->name }}</td><td>{{ $n->curso }}</td><td>{{ $n->periodo }}</td><td><b>{{ number_format($n->nota, 2) }}</b></td></tr>
    @endforeach</tbody>
  </table></div>
  @endif
</div>
@endsection
