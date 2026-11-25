@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
<div class="crumbs">Secretaría / Inicio</div>
<div class="page-head">
  <div><h1>Panel de Secretaría</h1><p>Acceso a la gestión de matrícula no regular.</p></div>
  <span class="chip plain" style="background:var(--sand);color:var(--brown)">Periodo activo · {{ $cfg['periodo'] }}</span>
</div>
<div class="grid g3">
  <div class="card kpi"><div class="lbl">Alumnos no regulares <svg class="i"><use href="#i-users"/></svg></div><div class="val">{{ $kpi['alumnos'] }}</div><div class="sub">{{ $kpi['casos'] }} casos</div></div>
  <div class="card kpi warn"><div class="lbl">Riesgo alto <svg class="i"><use href="#i-alert"/></svg></div><div class="val">{{ $kpi['criticos'] }}</div><div class="sub">Matrícula en 3.ª vez</div></div>
  <div class="card kpi"><div class="lbl">En seguimiento <svg class="i"><use href="#i-clock"/></svg></div><div class="val">{{ $kpi['seguimiento'] }}</div><div class="sub">Casos con acompañamiento</div></div>
</div>
<div class="card card-pad" style="margin-top:18px">
  <h2 style="margin-bottom:12px">Accesos rápidos</h2>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn" href="{{ route('alumnos') }}"><svg class="i sm"><use href="#i-users"/></svg>Alumnos no regulares</a>
    <a class="btn ghost" href="{{ route('bitacora') }}"><svg class="i sm"><use href="#i-book"/></svg>Bitácora</a>
    <a class="btn ghost" href="{{ route('reportes') }}"><svg class="i sm"><use href="#i-chart"/></svg>Reportes</a>
  </div>
</div>
@endsection
