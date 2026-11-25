<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Inicio') · Matrícula No Regular</title>
  <script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('partials.icons')
@php
  $u = auth()->user();
  $navs = [
    'director' => [
      ['inicio', 'Inicio', 'home', 'inicio'],
      ['alumnos', 'Alumnos no regulares', 'users', 'alumnos*'],
      ['bitacora', 'Bitácora', 'book', 'bitacora*'],
      ['director.notas', 'Notas de estudiantes', 'table', 'director.notas*'],
      ['reportes', 'Reportes', 'chart', 'reportes*'],
      ['configuracion', 'Configuración', 'cog', 'configuracion*'],
    ],
    'secretaria' => [
      ['secretaria.dashboard', 'Inicio', 'home', 'secretaria.*'],
      ['alumnos', 'Alumnos no regulares', 'users', 'alumnos*'],
      ['bitacora', 'Bitácora', 'book', 'bitacora*'],
      ['reportes', 'Reportes', 'chart', 'reportes*'],
    ],
    'profesor' => [
      ['profesor.dashboard', 'Inicio', 'home', 'profesor.dashboard'],
      ['profesor.notas.index', 'Notas de mis cursos', 'book', 'profesor.notas.*'],
    ],
    'alumno' => [
      ['alumno.dashboard', 'Inicio', 'home', 'alumno.dashboard'],
      ['alumno.notas.index', 'Mis notas', 'book', 'alumno.notas.*'],
    ],
  ];
  $nav = $navs[$u->role] ?? [];
  $esGestion = $u->hasRole('director', 'secretaria');
  $iniciales = collect(explode(' ', $u->name))->filter()->map(fn($p)=>mb_substr($p,0,1))->take(2)->implode('');
@endphp
<div class="app">
  <aside class="side" id="side">
    <div class="brand">
      <div class="brand-mark">M</div>
      <div><b>Matrícula No Regular</b><span>Seguimiento académico</span></div>
    </div>
    <nav class="nav">
      <div class="nav-label">Gestión académica</div>
      @foreach($nav as [$route, $label, $icon, $pattern])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">
          <svg class="i"><use href="#i-{{ $icon }}"/></svg>{{ $label }}
          @if($esGestion && in_array($route, ['inicio', 'secretaria.dashboard'], true) && $alertasAltas)<span class="badge">{{ $alertasAltas }}</span>@endif
        </a>
      @endforeach
    </nav>
    <div class="side-foot">
      <b>{{ $cfg['universidad'] }}</b><br>
      {{ $cfg['facultad'] }}<br>{{ $cfg['escuela'] }}<br>
      <span>Periodo activo · {{ $cfg['periodo'] }}</span>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="top">
      <button class="icon-btn menu-btn" id="menuBtn" aria-label="Abrir menú"><svg class="i"><use href="#i-menu"/></svg></button>
      @if($esGestion)
      <div class="search" id="search">
        <svg class="i"><use href="#i-search"/></svg>
        <input type="text" id="searchInput" placeholder="Buscar alumno, código o curso…" autocomplete="off" aria-label="Búsqueda global">
        <kbd>Ctrl K</kbd>
        <div class="results" id="results" role="listbox"></div>
      </div>
      @endif
      <div class="top-right">
        <span class="date">{{ now()->translatedFormat('d M Y') }}</span>
        <button class="icon-btn" id="themeBtn" aria-label="Cambiar tema"><svg class="i"><use href="#i-moon"/></svg></button>
        @if($esGestion)
        <div class="wrap">
          <button class="icon-btn" id="bellBtn" aria-label="Notificaciones"><svg class="i"><use href="#i-bell"/></svg>@if(count($alertas))<span class="dot"></span>@endif</button>
          <div class="pop" id="bellPop">
            <header><span>Notificaciones</span><span class="muted small">{{ count($alertas) }} pendientes</span></header>
            @forelse(array_slice($alertas, 0, 6) as $a)
              <a class="alert-item" href="{{ route('bitacora', $a['codigo']) }}">
                <span class="ico {{ $a['prioridad'] }}"><svg class="i sm"><use href="#i-alert"/></svg></span>
                <div><b>{{ $a['titulo'] }}</b><p>{{ $a['detalle'] }}</p></div>
              </a>
            @empty
              <div class="empty-state">Sin alertas pendientes 🎉</div>
            @endforelse
          </div>
        </div>
        @endif
        <div class="user">
          <span class="avatar">{{ $iniciales }}</span>
          <div><b>{{ $u->name }}</b><span>{{ $u->roleLabel() }}</span></div>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf
          <button class="icon-btn" aria-label="Cerrar sesión" title="Cerrar sesión"><svg class="i"><use href="#i-logout"/></svg></button>
        </form>
      </div>
    </header>

    <main class="content">
      @yield('content')
    </main>
  </div>
</div>

<div class="toasts" id="toasts" @if(session('toast')) data-flash="{{ session('toast') }}" @endif></div>

<div class="overlay" id="confirm" role="dialog" aria-modal="true">
  <div class="modal" style="max-width:440px">
    <header><h2 id="confirmTitle">¿Confirmar acción?</h2></header>
    <div class="body"><p class="muted" id="confirmText" style="margin:6px 0 0"></p></div>
    <footer><button class="btn ghost" data-close>Cancelar</button><button class="btn danger" id="confirmOk">Confirmar</button></footer>
  </div>
</div>
<div class="tip" id="tip"></div>
<script>window.APP={buscar:@json(route('api.buscar')),csrf:@json(csrf_token()),descartar:@json(url('/api/alertas'))};</script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
