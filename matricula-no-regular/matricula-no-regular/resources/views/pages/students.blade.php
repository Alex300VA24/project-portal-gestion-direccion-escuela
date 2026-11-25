@extends('layouts.app')
@section('title', 'Alumnos no regulares')
@section('content')
<div class="crumbs">Gestión académica / Alumnos no regulares</div>
<div class="page-head">
  <div><h1>Alumnos no regulares</h1><p>Todos los casos de matrícula no regular de la escuela. Cambia el estado o el motivo directamente en la tabla.</p></div>
  <button class="btn" data-open="#addModal"><svg class="i sm"><use href="#i-plus"/></svg>Registrar alumno</button>
</div>
<div class="card">
  <div class="card-head" style="padding-bottom:8px"><h2>Listado general <span class="chip plain" style="background:var(--sand);color:var(--brown);margin-left:8px" data-count>{{ count($cases) }} casos</span></h2></div>
  @php $ciclos = collect($cases)->pluck('ciclo')->unique()->sort()->values(); @endphp
  @include('partials.cases-table', ['manage' => true, 'ciclos' => $ciclos])
</div>

@if($errors->any())<span data-reopen="#addModal" hidden></span>@endif
<div class="overlay" id="addModal" role="dialog" aria-modal="true" aria-labelledby="addTitle">
  <form class="modal" method="POST" action="{{ route('alumnos.store') }}">
    @csrf
    <header><h2 id="addTitle">Registrar alumno no regular</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><svg class="i"><use href="#i-x"/></svg></button></header>
    <div class="body">
      <div class="row">
        <div class="field"><label for="codigo">Código *</label><input type="text" id="codigo" name="codigo" value="{{ old('codigo') }}" inputmode="numeric" placeholder="1022700619">@error('codigo')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="grupo">Grupo</label><input type="number" id="grupo" name="grupo" min="1" max="9" value="{{ old('grupo', 1) }}"></div>
      </div>
      <div class="field"><label for="nombre">Apellidos y nombres *</label><input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" placeholder="Lujan Meza Juan Carlos">@error('nombre')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="field"><label for="curso">Curso repetido *</label>
        <select id="curso" name="curso"><option value="">Selecciona un curso…</option>
          @foreach(collect($cursos)->groupBy('ciclo') as $ciclo => $list)
            <optgroup label="Ciclo {{ $ciclo }}">@foreach($list as $c)<option @selected(old('curso') === $c['curso'])>{{ $c['curso'] }}</option>@endforeach</optgroup>
          @endforeach
        </select>@error('curso')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="row">
        <div class="field"><label for="veces">Matrícula N.º *</label><select id="veces" name="veces"><option value="2" @selected(old('veces')==2)>2.ª vez</option><option value="3" @selected(old('veces',3)==3)>3.ª vez (última oportunidad)</option></select></div>
        <div class="field"><label for="motivo">Motivo *</label><select id="motivo" name="motivo">@foreach($motivos as $m)<option @selected(old('motivo','Sin definir')===$m)>{{ $m }}</option>@endforeach</select></div>
      </div>
    </div>
    <footer><button type="button" class="btn ghost" data-close>Cancelar</button><button class="btn">Registrar y abrir bitácora</button></footer>
  </form>
</div>
@endsection
