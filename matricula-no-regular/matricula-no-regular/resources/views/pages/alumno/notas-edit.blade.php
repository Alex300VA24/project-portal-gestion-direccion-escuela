@extends('layouts.app')
@section('title', 'Editar nota')
@section('content')
<div class="crumbs">Alumno / Mis notas / Editar</div>
<div class="page-head"><div><h1>Editar nota</h1><p>{{ $nota->curso }} · {{ $nota->periodo }}</p></div></div>
<div class="card card-pad" style="max-width:560px">
  @include('partials.nota-form', ['action' => route('alumno.notas.update', $nota), 'nota' => $nota])
</div>
@endsection
