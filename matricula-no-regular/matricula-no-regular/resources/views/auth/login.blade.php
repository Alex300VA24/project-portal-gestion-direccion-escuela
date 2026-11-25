@extends('layouts.guest')
@section('title', 'Iniciar sesión')
@section('content')
<h1 style="font-size:24px;margin:18px 0 4px">Iniciar sesión</h1>
<p class="muted" style="margin:0 0 18px">Ingresa con tu cuenta institucional del portal.</p>
<form method="POST" action="{{ route('login.store') }}">
  @csrf
  <div class="field"><label for="email">Correo</label><input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label for="password">Contraseña</label><input type="password" id="password" name="password" autocomplete="current-password" required>@error('password')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="field"><label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="remember" value="1"> Mantener sesión iniciada</label></div>
  <button class="btn" style="width:100%;justify-content:center">Entrar</button>
</form>
@endsection
