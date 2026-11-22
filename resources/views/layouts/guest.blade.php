<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Acceso seguro al {{ config('portal.name') }}.">
    <title>Acceso · {{ config('portal.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-informatica.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fira-code:500,600|fira-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <script>
        (() => { const d = document.documentElement.dataset, s = localStorage; d.theme = s.getItem('portal-theme') || 'light'; d.contrast = s.getItem('portal-contrast') || 'normal'; d.fontSize = s.getItem('portal-font-size') || 'normal'; })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="site-body auth-body">
    <x-portal.redes-defs />
    <x-portal.redes-layer color="rgba(23,34,77,.07)" mask="radial-gradient(ellipse 60% 60% at 50% 50%, transparent 30%, #000)" style="position:fixed" />
    <a class="skip-link" href="#contenido">Saltar al formulario</a>

    <header class="auth-top">
        <x-portal.brand variant="auth" :href="route('login')" />
        <a class="auth-back" href="{{ route('landing') }}"><x-portal.module-icon d="M19 12H5M11 6l-6 6 6 6" :size="17" />Volver al inicio</a>
    </header>

    <main id="contenido" class="auth-stage">
        <div class="auth-card {{ $errors->any() ? 'is-error' : '' }}">
            <aside class="auth-context" aria-label="Sobre el portal">
                <x-portal.redes-layer color="rgba(125,229,186,.11)" />
                <span class="glow"></span>
                <img class="auth-logo" src="{{ asset('img/logo-informatica.png') }}" alt="Escuela de Ingeniería Informática">
                <div class="auth-context-copy">
                    <h2>Un solo acceso para <span class="hl-mint">todos los sistemas</span> de la escuela.</h2>
                    <p>Ingresa con tu cuenta institucional y continúa en los módulos habilitados para tu rol.</p>
                </div>
                <ul class="auth-points">
                    @foreach (['Módulos según tu rol', 'Una cuenta para 11 sistemas', 'Sesión entre módulos'] as $point)
                        <li><x-portal.module-icon d="M5 12.5l4.5 4.5L19 7.5" :size="16" />{{ $point }}</li>
                    @endforeach
                </ul>
            </aside>

            <section class="auth-panel">
                <div class="auth-form-frame">
                    {{ $slot }}
                </div>
            </section>
        </div>
    </main>
@livewireScriptConfig
</body>
</html>
