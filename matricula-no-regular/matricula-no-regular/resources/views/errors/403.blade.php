@extends('layouts.guest')
@section('title', 'Acceso denegado')
@section('content')
<h1 style="font-size:24px;margin:18px 0 4px">Acceso denegado</h1>
<p class="muted" style="margin:0 0 18px">{{ $exception->getMessage() ?: 'No tienes permiso para acceder a esta sección.' }}</p>
@auth
  <a class="btn" href="{{ route('home') }}">Ir a mi panel</a>
@else
  <a class="btn" href="{{ route('login') }}">Iniciar sesión</a>
@endauth
@endsection
