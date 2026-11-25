@extends('layouts.app')
@section('title', 'Notas de mis cursos')
@section('content')
<div class="crumbs">Profesor / Notas de mis cursos</div>
<div class="page-head"><div><h1>Notas de mis cursos</h1><p>Valida las notas registradas por los alumnos u obsérvalas con un comentario para que las corrijan. No puedes modificar el valor de la nota.</p></div></div>

@if($errors->any())
<div class="card card-pad" style="margin-bottom:14px;border-color:var(--terra)"><b style="color:var(--terra-ink)">{{ $errors->first() }}</b></div>
@endif

<div class="card">
  <form method="GET" action="{{ route('profesor.notas.index') }}" class="filters">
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
    <div style="display:flex;gap:8px"><button class="btn">Filtrar</button><a class="btn ghost" href="{{ route('profesor.notas.index') }}">Limpiar</a></div>
  </form>
  @if($notas->isEmpty())
    <div class="empty-state">No hay notas que coincidan con los filtros.</div>
  @else
  <div class="tbl-wrap"><table>
    <thead><tr><th>Alumno</th><th>Curso</th><th>Periodo</th><th>Nota</th><th>Revisión</th><th>Acciones</th></tr></thead>
    <tbody>@foreach($notas as $n)
      <tr>
        <td><b>{{ $n->alumno->name }}</b><div class="small muted">{{ $n->alumno->email }}</div></td>
        <td>{{ $n->curso }}@if($n->observacion)<div class="small muted">{{ $n->observacion }}</div>@endif</td>
        <td>{{ $n->periodo }}</td>
        <td><b>{{ number_format($n->nota, 2) }}</b><div class="small muted">{{ $n->aprobada() ? 'Aprobado' : 'Desaprobado' }}</div></td>
        <td>@include('partials.nota-estado', ['n' => $n])
          @if($n->comentario_profesor)<div class="small muted">{{ $n->comentario_profesor }}</div>@endif</td>
        <td>
          <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            @if($n->estado !== \App\Models\Nota::VALIDADA)
            <form method="POST" action="{{ route('profesor.notas.update', $n) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="validada"><button class="btn sm"><svg class="i sm"><use href="#i-check"/></svg>Validar</button></form>
            @endif
            @if($n->estado !== \App\Models\Nota::OBSERVADA)
            <form method="POST" action="{{ route('profesor.notas.update', $n) }}" style="display:flex;gap:6px">@csrf @method('PATCH')<input type="hidden" name="estado" value="observada"><input type="text" name="comentario" placeholder="Motivo de la observación" maxlength="255" required style="min-width:170px"><button class="btn ghost sm">Observar</button></form>
            @endif
            @if($n->estado !== \App\Models\Nota::PENDIENTE)
            <form method="POST" action="{{ route('profesor.notas.update', $n) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="pendiente"><button class="btn ghost sm">Reabrir</button></form>
            @endif
          </div>
        </td>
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
