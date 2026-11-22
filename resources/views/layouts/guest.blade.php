<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Acceso seguro al Portal EII.">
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
    <span class="blob blob-navy" style="width:720px;height:720px;right:-220px;top:-260px"></span>
    <span class="blob blob-mint" style="width:640px;height:640px;left:-220px;bottom:-260px;animation-delay:-9s"></span>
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
                <div>
                    <h2>Un solo acceso para <span class="hl-mint">todos los sistemas</span> de la escuela.</h2>
                    <p style="margin-top:14px">Ingresa con tu cuenta institucional y continúa en los módulos habilitados para tu rol.</p>
                </div>
                @php
                    $codes = array_keys(config('portal.modules'));
                    $inner = ['CAL', 'INV', 'TES', 'COT'];
                    $outer = array_values(array_diff($codes, $inner));
                    $place = fn (array $list, float $r) => collect($list)->values()->map(fn ($c, $i) => [
                        'c' => $c, 'x' => round(50 + $r * cos((-90 + $i * 360 / count($list)) * M_PI / 180), 2), 'y' => round(50 + $r * sin((-90 + $i * 360 / count($list)) * M_PI / 180), 2),
                    ]);
                @endphp
                <div class="auth-orbit" aria-hidden="true">
                    <i></i><i class="in"></i>
                    @foreach ($place($inner, 25) as $n)<span class="chip g" style="left:{{ $n['x'] }}%;top:{{ $n['y'] }}%"><span>{{ $n['c'] }}</span></span>@endforeach
                    @foreach ($place($outer, 48) as $n)<span class="chip" style="left:{{ $n['x'] }}%;top:{{ $n['y'] }}%"><span>{{ $n['c'] }}</span></span>@endforeach
                    <span class="lock"><x-portal.module-icon d="M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3" /></span>
                </div>
                <ul class="auth-points">
                    @foreach (['Módulos según tu rol', 'Una cuenta para 11 sistemas', 'Sesión entre módulos'] as $point)
                        <li><x-portal.module-icon d="M5 12.5l4.5 4.5L19 7.5" :size="15" />{{ $point }}</li>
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
