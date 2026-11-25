@extends('layouts.app')
@section('title', 'Configuración')
@section('content')
<div class="crumbs">Gestión académica / Configuración</div>
<div class="page-head"><div><h1>Configuración</h1><p>Ajusta el perfil del director y las reglas de alerta del sistema.</p></div></div>
<div class="grid" style="grid-template-columns:1fr 1fr;align-items:start">
  <form class="card card-pad" method="POST" action="{{ route('configuracion.update') }}">
    @csrf @method('PUT')
    <h2 style="margin-bottom:16px">Perfil y reglas</h2>
    <div class="field"><label for="director">Nombre del director *</label><input type="text" id="director" name="director" value="{{ old('director', $cfg['director']) }}">@error('director')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="row">
      <div class="field"><label for="cargo">Cargo *</label><input type="text" id="cargo" name="cargo" value="{{ old('cargo', $cfg['cargo']) }}"></div>
      <div class="field"><label for="periodo">Periodo activo *</label><input type="text" id="periodo" name="periodo" value="{{ old('periodo', $cfg['periodo']) }}">@error('periodo')<div class="err">{{ $message }}</div>@enderror</div>
    </div>
    <div class="row">
      <div class="field"><label for="umbral">Casos para marcar “alta repitencia” *</label><input type="number" id="umbral" name="umbral" min="1" max="20" value="{{ old('umbral', $cfg['umbral']) }}"></div>
      <div class="field"><label for="dias_alerta">Avisar revisiones con (días) *</label><input type="number" id="dias_alerta" name="dias_alerta" min="1" max="60" value="{{ old('dias_alerta', $cfg['dias_alerta']) }}"></div>
    </div>
    <button class="btn"><svg class="i sm"><use href="#i-check"/></svg>Guardar cambios</button>
  </form>
  <div class="grid">
    <div class="card card-pad"><h2 style="margin-bottom:12px">Institución</h2>
      <p style="margin:0 0 4px"><b>{{ $cfg['universidad'] }}</b></p><p class="muted" style="margin:0">{{ $cfg['facultad'] }}<br>{{ $cfg['escuela'] }} · {{ $cfg['sede'] }}</p>
      <p class="muted small" style="margin:12px 0 0">Los datos iniciales provienen del reporte «Matriculados en 3.ª vez de matrícula» del periodo 2026-II.</p></div>
    <div class="card card-pad"><h2 style="margin-bottom:12px">Datos del sistema</h2>
      <div class="danger-zone"><div><b>Restablecer datos</b><p class="muted small" style="margin:2px 0 0">Vuelve al reporte original y borra tus entradas de bitácora.</p></div>
        <form method="POST" action="{{ route('configuracion.reset') }}" data-confirm-title="¿Restablecer todos los datos?" data-confirm="Se perderán las entradas de bitácora, los cambios de estado y los alumnos agregados. Esta acción no se puede deshacer.">@csrf
          <button class="btn danger sm"><svg class="i sm"><use href="#i-refresh"/></svg>Restablecer</button></form></div></div>
  </div>
</div>
@endsection
