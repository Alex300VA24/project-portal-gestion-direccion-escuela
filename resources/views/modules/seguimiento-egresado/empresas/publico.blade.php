{{--
    Página aislada para quien responde con enlace (empresas): solo la encuesta.
    No usa el armazón del portal (sin sidebar, sin migas, sin «Volver al portal»).
    Toma los colores y la tipografía del portal, pero no modifica sus estilos.
--}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Encuesta empresarial') · Universidad Nacional de Trujillo</title>
    @if ($escudo = config('portal.images.escudo'))
        <link rel="icon" href="{{ asset($escudo) }}">
    @endif
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/seguimiento-egresado.css') }}">
    <style>
        .sg-pub { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
        .sg-pub-cabecera { flex: none; background: var(--sg-navy); color: var(--sg-on-dark); }
        .sg-pub-cabecera > div { display: flex; align-items: center; gap: var(--sg-space-3); max-width: 860px; margin: 0 auto; padding: var(--sg-space-3) var(--sg-space-4); }
        .sg-pub-marca { flex: none; width: 36px; height: 36px; object-fit: contain; }
        .sg-pub-cabecera strong { display: block; line-height: 1.3; }
        .sg-pub-cabecera small { display: block; color: var(--sg-sidebar-muted); font-size: 12px; }
        .sg-pub-contenido { flex: 1; width: 100%; display: flex; flex-direction: column; justify-content: center; padding: var(--sg-space-6) var(--sg-space-4) var(--sg-space-10); }
        .sg-pub-contenido h1 { margin: 0 0 var(--sg-space-2); color: var(--sg-navy); font-size: clamp(24px, 4vw, 30px); line-height: 1.25; }
        .sg-pub .sg-footer { flex: none; }
        .sg-pub-pie { max-width: 860px; margin: 0 auto; padding-inline: var(--sg-space-4); justify-content: center; text-align: center; }
    </style>
    @stack('styles')
</head>
<body>
<div class="sg sg-pub">
    <a class="sg-skip-link" href="#contenido">Saltar al contenido</a>
    <header class="sg-pub-cabecera">
        <div>
            @if ($escudo)
                <img class="sg-pub-marca" src="{{ asset($escudo) }}" alt="">
            @endif
            <span><strong>Seguimiento al Egresado</strong><small>Ingeniería Informática · Universidad Nacional de Trujillo</small></span>
        </div>
    </header>
    <main class="sg-pub-contenido" id="contenido" tabindex="-1">
        @yield('content')
    </main>
    <footer class="sg-footer"><div class="sg-footer-inner sg-pub-pie">{{ config('portal.institution') }}</div></footer>
</div>
@stack('scripts')
</body>
</html>
