@extends('layouts.app')
@section('title', 'Mis notas')
@section('content')
<div class="crumbs">Alumno / Mis notas</div>
<div class="page-head"><div><h1>Mis notas</h1><p>Registra la nota final de tus cursos por periodo y revisa tu resumen. Una nota por curso y periodo.</p></div></div>
<div class="two">
  <div class="grid">
    @forelse($porPeriodo as $periodo => $g)
    <div class="card">
      <div class="card-head" style="padding-bottom:10px">
        <h2>Periodo {{ $periodo }}</h2>
        <span class="muted small">{{ $g['notas']->count() }} {{ $g['notas']->count() === 1 ? 'curso' : 'cursos' }} · {{ $g['aprobados'] }} aprobados · <b>Promedio {{ number_format($g['promedio'], 2) }}</b></span>
      </div>
      <div class="tbl-wrap"><table>
        <thead><tr><th>Curso</th><th>Ciclo</th><th>Nota</th><th>Condición</th><th>Revisión</th><th></th></tr></thead>
        <tbody>@foreach($g['notas'] as $n)
          <tr>
            <td>{{ $n->curso }}@if($n->observacion)<div class="small muted">{{ $n->observacion }}</div>@endif
              @if($n->comentario_profesor)<div class="small" style="color:var(--terra-ink)">Profesor: {{ $n->comentario_profesor }}</div>@endif</td>
            <td>{{ $n->ciclo ?? '—' }}</td>
            <td><b>{{ number_format($n->nota, 2) }}</b></td>
            <td><span class="chip {{ $n->aprobada() ? 'reg' : 'alto' }}">{{ $n->aprobada() ? 'Aprobado' : 'Desaprobado' }}</span></td>
            <td>@include('partials.nota-estado', ['n' => $n])</td>
            <td class="nowrap" style="text-align:right">
              @can('update', $n)
              <a class="btn ghost sm" href="{{ route('alumno.notas.edit', $n) }}"><svg class="i sm"><use href="#i-pencil"/></svg>Editar</a>
              <form method="POST" action="{{ route('alumno.notas.destroy', $n) }}" style="display:inline" data-confirm-title="¿Eliminar esta nota?" data-confirm="Se eliminará la nota de {{ $n->curso }} ({{ $n->periodo }}).">@csrf @method('DELETE')
                <button class="btn ghost sm" aria-label="Eliminar"><svg class="i sm"><use href="#i-trash"/></svg></button></form>
              @else<span class="small muted">Bloqueada</span>
              @endcan
            </td>
          </tr>
        @endforeach</tbody>
      </table></div>
    </div>
    @empty
    <div class="card"><div class="empty-state">Aún no has registrado notas. Usa el formulario para agregar la primera.</div></div>
    @endforelse
  </div>
  <div class="card card-pad sticky">
    <h2 style="margin-bottom:14px">Registrar nota</h2>
    @include('partials.nota-form', ['action' => route('alumno.notas.store'), 'nota' => null])
  </div>
</div>
@endsection
