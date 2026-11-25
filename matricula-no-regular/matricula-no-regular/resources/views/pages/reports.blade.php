@extends('layouts.app')
@section('title', 'Reportes')
@section('content')
@php $qs = request()->query(); @endphp
<div class="crumbs">Gestión académica / Reportes</div>
<div class="page-head">
  <div><h1>Reportes académicos</h1><p>Indicadores para la toma de decisiones de la dirección de escuela.</p></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn ghost" target="_blank" href="{{ route('reportes.export', ['pdf'] + $qs) }}"><svg class="i sm"><use href="#i-file"/></svg>PDF</a>
    <a class="btn" href="{{ route('reportes.export', ['excel'] + $qs) }}" onclick="toast('Descargando reporte en formato Excel (CSV)…')"><svg class="i sm"><use href="#i-download"/></svg>Exportar a Excel</a>
  </div>
</div>

<form class="card filters" method="GET" action="{{ route('reportes') }}" data-auto>
  <div class="f"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $f['desde'] }}"></div>
  <div class="f"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $f['hasta'] }}"></div>
  <div class="f"><label for="periodo">Periodo académico</label><select id="periodo" name="periodo">@foreach($periodos as $p)<option @selected($p===$f['periodo'])>{{ $p }}</option>@endforeach</select></div>
  <div class="f"><label for="ciclo">Ciclo</label><select id="ciclo" name="ciclo"><option value="">Todos</option>@foreach($ciclosDisp as $c)<option value="{{ $c }}" @selected((string)$c===(string)$f['ciclo'])>Ciclo {{ $c }}</option>@endforeach</select></div>
  <div class="f"><label for="estado">Estado</label><select id="estado" name="estado"><option value="">Todos</option>@foreach($estados as $e)<option @selected($e===$f['estado'])>{{ $e }}</option>@endforeach</select></div>
  <a class="btn ghost" href="{{ route('reportes') }}"><svg class="i sm"><use href="#i-refresh"/></svg>Restablecer</a>
  <div class="muted small" style="width:100%">{{ $cfg['facultad'] }} · {{ $cfg['escuela'] }} · Datos consolidados al {{ now()->translatedFormat('d \d\e F \d\e Y') }}</div>
</form>

<div class="grid g4" style="margin-top:18px">
  <div class="card kpi"><div class="lbl">Alumnos no regulares<svg class="i"><use href="#i-users"/></svg></div><div class="val">{{ $kpi['alumnos'] }}</div><div class="sub">{{ $kpi['casos'] }} casos en {{ $f['periodo'] }}</div></div>
  <div class="card kpi"><div class="lbl">Cursos afectados<svg class="i"><use href="#i-book"/></svg></div><div class="val">{{ $kpi['cursos'] }}</div><div class="sub">con al menos un caso</div></div>
  <div class="card kpi"><div class="lbl">Cobertura de seguimiento<svg class="i"><use href="#i-check"/></svg></div><div class="val">{{ $kpi['cobertura'] }} %</div><div class="sub">casos con bitácora propia</div></div>
  <div class="card kpi warn"><div class="lbl">Entradas registradas<svg class="i"><use href="#i-calendar"/></svg></div><div class="val">{{ $kpi['entradas'] }}</div><div class="sub">{{ $kpi['regularizados'] }} regularizado(s) en el rango</div></div>
</div>

<div class="charts">
  <div class="card chart-box"><h2>Repitencia por curso</h2><p class="muted small" style="margin:0 0 10px">Número de casos · cursos de mayor incidencia</p><div id="chCursos"></div></div>
  <div class="card chart-box"><h2>Motivos de no regularidad</h2><p class="muted small" style="margin:0">Motivo principal por caso</p>
    <div class="donut-wrap"><div id="chMotivos"></div></div><div class="legend" id="lgMotivos"></div></div>
</div>
<div class="charts" style="grid-template-columns:1fr 1fr">
  <div class="card chart-box"><h2>Casos por ciclo</h2><p class="muted small" style="margin:0 0 10px">Distribución en el plan de estudios</p><div id="chCiclos"></div></div>
  <div class="card chart-box"><h2>Estado del seguimiento</h2><p class="muted small" style="margin:0">Situación actual de cada caso</p>
    <div class="donut-wrap"><div id="chEstados"></div></div><div class="legend" id="lgEstados"></div></div>
</div>

<div class="card" style="margin-top:18px">
  <div class="card-head" style="padding-bottom:12px"><h2>Detalle del reporte</h2><span class="muted small">{{ count($cases) }} casos</span></div>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Código</th><th>Alumno</th><th>Curso</th><th>Ciclo</th><th>Matrícula</th><th>Motivo</th><th>Estado</th></tr></thead>
    <tbody>@forelse($cases as $c)<tr><td>{{ $c['codigo'] }}</td><td>{{ $c['nombre'] }}</td><td>{{ $c['curso'] }}</td><td>{{ $c['ciclo'] }}</td><td>{{ $c['veces'] }}.ª</td><td>{{ $c['motivo'] }}</td><td><span class="chip {{ $estadoCls[$c['estado']] }}">{{ $c['estado'] }}</span></td></tr>
    @empty<tr><td colspan="7"><div class="empty-state">No hay casos para los filtros seleccionados.</div></td></tr>@endforelse</tbody></table></div>
</div>
<script type="application/json" id="chart-data">{!! json_encode($charts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
