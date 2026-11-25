@php
  $identidad = \App\Modules\SeguimientoEgresado\Services\Accesos\SesionAcceso::desde(request())->egresado();
  $esEgresado = $identidad?->perfil === \App\Modules\SeguimientoEgresado\Support\Accesos\Perfil::Egresado;
@endphp
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="color-scheme" content="light">
  <meta name="robots" content="noindex, nofollow">
  <meta name="referrer" content="no-referrer">
  <title>@yield('title', 'Mi seguimiento') · Seguimiento al Egresado | UNT</title>
  <link rel="stylesheet" href="{{ asset('css/seguimiento-egresado.css') }}">
  @include('modules.seguimiento-egresado.egresado._estilos')
  @stack('styles')
</head>
<body class="sg sgs-scope">
<a class="sg-skip-link" href="#contenido">Saltar al contenido</a>
{{-- Mismo armazón que el resto del módulo, pero el menú solo ofrece las opciones del propio egresado. --}}
<div class="sg-shell">
  <aside class="sg-sidebar" aria-label="Módulo Seguimiento al Egresado">
    <div class="sg-sidebar-head">
      <a class="sg-brand" href="{{ $esEgresado ? route('seguimiento-egresado.egresado.inicio') : '#contenido' }}" aria-label="Seguimiento al Egresado">
        <img class="sg-brand-mark" src="{{ asset('img/logo-informatica.png') }}" alt="">
        <span class="sg-brand-copy"><strong>Seguimiento al Egresado</strong><small>Portal Gestión Dirección</small></span>
      </a>
      @if ($esEgresado)
        <button class="sg-menu-toggle" type="button" aria-label="Menú de navegación" aria-controls="sg-navigation" aria-expanded="false" hidden>
          @include('modules.seguimiento-egresado.partials.icon', ['name' => 'menu'])
          <span>Menú</span>
        </button>
      @endif
    </div>
    @if ($esEgresado)
      <nav class="sg-navigation" id="sg-navigation" aria-label="Mi expediente">
        <div class="sg-nav">
          @foreach ([
            ['seguimiento-egresado.egresado.inicio', 'seguimiento-egresado.egresado.inicio', 'Inicio', 'home'],
            ['seguimiento-egresado.egresado.contacto', 'seguimiento-egresado.egresado.contacto*', 'Mi contacto', 'mail'],
            ['seguimiento-egresado.egresado.historial', 'seguimiento-egresado.egresado.historial*', 'Mi historial', 'clipboard'],
          ] as [$ruta, $patron, $texto, $icono])
            <a class="sg-nav-link {{ request()->routeIs($patron) ? 'sg-active' : '' }}" href="{{ route($ruta) }}" @if(request()->routeIs($patron)) aria-current="page" @endif>
              @include('modules.seguimiento-egresado.partials.icon', ['name' => $icono])
              <span>{{ $texto }}</span>
            </a>
          @endforeach
        </div>
        <a class="sg-module-switch" href="{{ route('dashboard') }}">
          <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
          <span>Cambiar de módulo</span>
        </a>
      </nav>
    @endif
  </aside>
  <div class="sg-main-area">
    <header class="sg-topbar">
      <div class="sg-container sg-topbar-inner">
        <nav class="sg-breadcrumb" aria-label="Ruta de navegación">
          <ol>
            <li><a href="{{ route('dashboard') }}">Portal</a></li>
            <li><span aria-current="page">Seguimiento al Egresado</span></li>
          </ol>
        </nav>
        @auth
          <details class="sg-user-menu">
            <summary class="sg-user-trigger" aria-label="Cuenta de {{ auth()->user()->name }}">
              <span class="sg-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</span>
              <span class="sg-user-name"><strong>{{ auth()->user()->name }}</strong><small>{{ \Illuminate\Support\Str::of(auth()->user()->getRoleNames()->first() ?? 'Usuario institucional')->replace('_', ' ') }}</small></span>
              <svg class="sg-user-chevron" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="sg-user-panel">
              <a href="{{ route('profile.edit') }}">Mi perfil</a>
              <form method="POST" action="{{ route('logout') }}">@csrf<button class="sg-user-salir" type="submit">Cerrar sesión</button></form>
            </div>
          </details>
        @endauth
      </div>
    </header>
    <main class="sg-main" id="contenido" tabindex="-1">
      @yield('content')
    </main>
    <footer class="sg-footer"><div class="sg-container sg-footer-inner"><span>Universidad Nacional de Trujillo</span></div></footer>
  </div>
</div>
<script>
  (() => {
    const sidebar = document.querySelector('.sg-sidebar');
    const button = sidebar.querySelector('.sg-menu-toggle');
    const navigation = sidebar.querySelector('.sg-navigation');
    if (!button || !navigation) return;
    const mobile = window.matchMedia('(max-width: 900px)');
    const setOpen = (open) => {
      const expanded = open && mobile.matches;
      sidebar.classList.toggle('sg-menu-open', expanded);
      button.setAttribute('aria-expanded', String(expanded));
    };
    button.hidden = false;
    sidebar.classList.add('sg-has-menu');
    button.addEventListener('click', () => setOpen(button.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && mobile.matches && button.getAttribute('aria-expanded') === 'true') {
        setOpen(false);
        button.focus();
      }
    });
    document.addEventListener('click', (event) => {
      if (!sidebar.contains(event.target)) setOpen(false);
    });
    sidebar.addEventListener('focusout', (event) => {
      if (!sidebar.contains(event.relatedTarget)) setOpen(false);
    });
    mobile.addEventListener('change', () => {
      if (mobile.matches && navigation.contains(document.activeElement)) button.focus();
      setOpen(false);
    });
  })();
</script>
@include('modules.seguimiento-egresado.partials.dialogo')
@stack('scripts')
</body>
</html>
