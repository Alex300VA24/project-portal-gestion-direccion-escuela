@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
<div class="crumbs">Gestión académica / Inicio</div>
<div class="page-head">
  <div><h1>Resumen académico</h1><p>Una visión integral para acompañar la continuidad de tus estudiantes.</p></div>
  <span class="chip plain" style="background:var(--sand);color:var(--brown)">Periodo activo · {{ $cfg['periodo'] }}</span>
</div>

<div class="grid g4">
  <div class="card kpi"><div class="lbl">Alumnos no regulares <svg class="i"><use href="#i-users"/></svg></div>
    <div class="val">{{ $kpi['alumnos'] }}</div><div class="sub">{{ $kpi['casos'] }} casos · {{ $kpi['seguimiento'] }} en seguimiento</div></div>
  <div class="card kpi warn"><div class="lbl">Casos críticos <svg class="i"><use href="#i-alert"/></svg></div>
    <div class="val">{{ $kpi['criticos'] }}</div><div class="sub">Matrícula en 3.ª vez · riesgo alto</div></div>
  <div class="card kpi"><div class="lbl">Cursos con alta repitencia <svg class="i"><use href="#i-book"/></svg></div>
    <div class="val">{{ $kpi['altaRepitencia'] }}</div>
    <div class="sub">@if($kpi['top']) Mayor: {{ $kpi['top']['curso'] }} · {{ number_format($kpi['top']['indice'],1,',','') }} % @else Sin datos @endif</div></div>
  <div class="card kpi warn"><div class="lbl">Alertas pendientes <svg class="i"><use href="#i-bell"/></svg></div>
    <div class="val">{{ $kpi['alertas'] }}</div><div class="sub">{{ $kpi['alertasAltas'] }} de prioridad alta requieren tu atención</div></div>
</div>

<div class="grid g2" style="margin-top:18px">
  <div class="card">
    <div class="card-head"><div><h2>Cursos con mayor repitencia</h2><p class="muted small" style="margin:2px 0 0">Participación en el total de casos · umbral de alerta: {{ $cfg['umbral'] }} casos</p></div></div>
    <div style="padding:10px 0 14px">
      @forelse($porCurso as $c)
        <div class="hbar"><div class="top2"><span>{{ $c['curso'] }} <span class="muted small">· Ciclo {{ $c['ciclo'] }}</span></span><b>{{ $c['casos'] }} · {{ number_format($c['indice'],1,',','') }} %</b></div>
          <div class="track"><div class="fill" style="width:{{ $c['indice'] / max($porCurso[0]['indice'],1) * 100 }}%"></div></div></div>
      @empty<div class="empty-state">Aún no hay casos registrados.</div>@endforelse
    </div>
  </div>
  <div class="card">
    <div class="card-head" style="padding-bottom:12px"><h2>Alertas pendientes</h2><span class="muted small">{{ $kpi['alertas'] }} en total</span></div>
    <div class="list">
      @forelse($alerts as $a)
        <div class="alert-item">
          <span class="ico {{ $a['prioridad'] }}"><svg class="i sm"><use href="#i-alert"/></svg></span>
          <a href="{{ route('bitacora', $a['codigo']) }}" style="flex:1"><b>{{ $a['titulo'] }}</b><p>{{ $a['detalle'] }}</p></a>
          <button class="x" data-dismiss="{{ $a['key'] }}" title="Descartar" aria-label="Descartar alerta"><svg class="i sm"><use href="#i-x"/></svg></button>
        </div>
      @empty<div class="empty-state" style="border-top:1px solid var(--line)">Todo al día. No hay alertas pendientes.</div>@endforelse
    </div>
  </div>
</div>

<div class="card" style="margin-top:18px">
  <div class="card-head" style="padding-bottom:8px">
    <div><h2>Estudiantes que necesitan atención <span class="chip alto plain" style="margin-left:8px" data-count>{{ count($cases) }} casos</span></h2>
      <p class="muted small" style="margin:2px 0 0">Situaciones críticas priorizadas por repitencia y continuidad académica.</p></div>
    <a class="btn ghost" href="{{ route('alumnos') }}">Ver todos los alumnos <svg class="i sm"><use href="#i-arrow-right"/></svg></a>
  </div>
  @include('partials.cases-table', ['manage' => false])
</div>
@endsection
