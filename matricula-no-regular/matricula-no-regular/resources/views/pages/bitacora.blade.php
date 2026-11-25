@extends('layouts.app')
@section('title', 'Bitácora · ' . $student['nombre'])
@section('content')
@php
  $caso = collect($cases)->firstWhere('id', $selectedCase) ?? $cases[0];
  $ini = collect(explode(' ', $student['nombre']))->take(2)->map(fn($p)=>mb_substr($p,0,1))->implode('');
  $peor = collect($cases)->contains('estado', 'Riesgo alto') ? 'Riesgo alto' : $cases[0]['estado'];
@endphp
<div class="crumbs">Inicio / Alumnos no regulares / Bitácora</div>
<div class="page-head">
  <div><h1>Bitácora y seguimiento</h1><p>Cada observación, un paso hacia la continuidad académica.</p></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <div style="min-width:260px"><label for="studentPick">Cambiar de alumno</label>
      <select id="studentPick">@foreach($allStudents as $s)<option value="{{ route('bitacora', $s['codigo']) }}" @selected($s['codigo']===$student['codigo'])>{{ $s['nombre'] }}</option>@endforeach</select></div>
    <a class="btn ghost" href="{{ route('home') }}"><svg class="i sm"><use href="#i-arrow-left"/></svg>Volver al resumen</a>
  </div>
</div>

<div class="card">
  <div class="profile">
    <span class="avatar lg">{{ $ini }}</span>
    <div>
      <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap"><h2>{{ $student['nombre'] }}</h2><span class="chip {{ $estadoCls[$peor] }}">{{ $peor }}</span></div>
      <div class="meta"><span>{{ $student['curricula'] }}</span><span>Código {{ $student['codigo'] }}</span><span>Escuela de Ingeniería Informática · UNT</span></div>
      <div class="stats">
        <div><b>{{ count($cases) }}</b><span>{{ count($cases) === 1 ? 'curso en no regular' : 'cursos en no regular' }}</span></div>
        <div><b>{{ $stats['entradas'] }}</b><span>entradas de seguimiento</span></div>
        <div><b>{{ $stats['pendientes'] }}</b><span>revisiones programadas</span></div>
        <div><b style="font-size:20px;padding-top:6px">{{ $stats['ultima'] ? \Carbon\Carbon::parse($stats['ultima'])->diffForHumans() : '—' }}</b><span>último seguimiento</span></div>
      </div>
    </div>
  </div>
  <div style="padding:0 22px 8px"><h3 style="font-size:14px;color:var(--muted);font-weight:600">Historial de matrícula no regular</h3></div>
  <div class="cases-strip">
    @foreach($cases as $c)
      <a class="case {{ $c['id'] === $caso['id'] ? 'on' : '' }}" href="{{ route('bitacora', [$student['codigo'], 'caso' => $c['id']]) }}">
        <small>{{ $c['periodo'] }} · {{ $c['veces'] }}.ª matrícula</small><b>{{ $c['curso'] }}</b>
        <small>Ciclo {{ $c['ciclo'] }} · Grupo {{ $c['grupo'] }}{{ $c['creditos'] ? ' · ' . $c['creditos'] . ' créditos' : '' }}</small>
        <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap" onclick="event.stopPropagation()">
          <span class="stwrap {{ $estadoCls[$c['estado']] }}"><select class="statesel {{ $estadoCls[$c['estado']] }}" data-patch="estado" data-url="{{ route('casos.update', $c['id']) }}" aria-label="Estado de {{ $c['curso'] }}">
            @foreach($estados as $e)<option @selected($e===$c['estado'])>{{ $e }}</option>@endforeach</select></span>
        </div>
      </a>
    @endforeach
  </div>
</div>

<div class="two" style="margin-top:20px">
  <section class="card">
    <div class="card-head">
      <div><h2>Registro cronológico</h2><p class="muted small" style="margin:2px 0 0">{{ count($entries) }} entradas · más recientes primero</p></div>
      <div class="seg-group" role="group" aria-label="Categoría">
        <button type="button" class="on" data-cat="">Todas</button>
        @foreach($categorias as $c)<button type="button" data-cat="{{ $c }}">{{ $c }}</button>@endforeach
      </div>
    </div>
    <div class="timeline">
      @foreach($entries as $e)
        <article class="entry {{ $e['auto'] ? 'auto' : '' }}" data-categoria="{{ $e['categoria'] }}">
          <div class="head">
            <span>{{ \Carbon\Carbon::parse($e['created_at'])->translatedFormat('d M Y · H:i') }} · {{ $e['curso'] }}</span>
            <span class="tag {{ $e['categoria'] }}">{{ $e['categoria'] }}</span>
          </div>
          <h3>{{ $e['titulo'] }}</h3>
          <p>{{ $e['observacion'] }}</p>
          @if($e['motivo'] !== 'Sin definir')<p class="small muted" style="margin-top:6px">Motivo: {{ $e['motivo'] }}</p>@endif
          @if($e['acuerdo'])<div class="agree"><svg class="i sm"><use href="#i-check"/></svg><div><b>Acuerdo:</b> {{ $e['acuerdo'] }}@if($e['fecha_seguimiento'])<div class="small muted" style="margin-top:2px"><svg class="i sm" style="vertical-align:-3px"><use href="#i-calendar"/></svg> Revisión el {{ \Carbon\Carbon::parse($e['fecha_seguimiento'])->translatedFormat('d \d\e F Y') }}</div>@endif</div></div>
          @elseif($e['fecha_seguimiento'])<div class="agree"><svg class="i sm"><use href="#i-calendar"/></svg><div>Revisión el {{ \Carbon\Carbon::parse($e['fecha_seguimiento'])->translatedFormat('d \d\e F Y') }}</div></div>@endif
          <div class="foot">
            <span>@if($e['fuente'])Fuente: {{ $e['fuente'] }} · @endif Registrado por {{ $e['autor'] }}</span>
            @unless($e['auto'])
            <form method="POST" action="{{ route('bitacora.destroy', $e['id']) }}" data-confirm-title="¿Eliminar esta entrada?" data-confirm="La entrada «{{ $e['titulo'] }}» se eliminará de la bitácora de {{ $student['nombre'] }}.">
              @csrf @method('DELETE')<button class="btn link" type="submit"><svg class="i sm"><use href="#i-trash"/></svg>Eliminar</button></form>
            @endunless
          </div>
        </article>
      @endforeach
      <div class="empty-state" id="noEntries" hidden>No hay entradas en esta categoría.</div>
    </div>
  </section>

  <aside class="card card-pad sticky">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px"><h2>Nueva entrada</h2><svg class="i" style="color:var(--terra)"><use href="#i-pencil"/></svg></div>
    <p class="muted small" style="margin:0 0 16px">Registra una observación y define un acuerdo de seguimiento.</p>
    @if($errors->any())<div class="banner small">Revisa los campos marcados.</div>@endif
    <form method="POST" action="{{ route('bitacora.store', $student['codigo']) }}">
      @csrf
      <div class="field"><label>Categoría *</label>
        <div class="radio-cards">
          @foreach($categorias as $i => $c)
            <div><input type="radio" name="categoria" id="cat{{ $i }}" value="{{ $c }}" @checked(old('categoria', 'Académico') === $c)><label for="cat{{ $i }}">{{ $c }}</label></div>
          @endforeach
        </div></div>
      <div class="field"><label for="caso_id">Curso *</label>
        <select id="caso_id" name="caso_id">@foreach($cases as $c)<option value="{{ $c['id'] }}" @selected(old('caso_id', $caso['id']) == $c['id'])>{{ $c['curso'] }}</option>@endforeach</select></div>
      <div class="field"><label for="motivo">Motivo de repitencia *</label>
        <select id="motivo" name="motivo">@foreach($motivos as $m)<option @selected(old('motivo', $caso['motivo']) === $m)>{{ $m }}</option>@endforeach</select></div>
      <div class="field"><label for="titulo">Título *</label><input type="text" id="titulo" name="titulo" value="{{ old('titulo') }}" maxlength="90" placeholder="Ej. Bajo rendimiento en el segundo parcial">@error('titulo')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="field"><label for="observacion">Observación *</label><textarea id="observacion" name="observacion" placeholder="Describe la situación y los antecedentes relevantes…">{{ old('observacion') }}</textarea>@error('observacion')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="field"><label for="acuerdo">Acuerdo con el estudiante</label><textarea id="acuerdo" name="acuerdo" style="min-height:64px" placeholder="Ej. Dos tutorías por semana">{{ old('acuerdo') }}</textarea></div>
      <div class="row">
        <div class="field"><label for="fecha_seguimiento">Fecha de revisión</label><input type="date" id="fecha_seguimiento" name="fecha_seguimiento" min="{{ now()->toDateString() }}" value="{{ old('fecha_seguimiento') }}">@error('fecha_seguimiento')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="fuente">Fuente</label><input type="text" id="fuente" name="fuente" value="{{ old('fuente') }}" placeholder="Ej. Asesoría académica"></div>
      </div>
      <button class="btn" style="width:100%;justify-content:center"><svg class="i sm"><use href="#i-plus"/></svg>Guardar entrada</button>
    </form>
  </aside>
</div>
@endsection
