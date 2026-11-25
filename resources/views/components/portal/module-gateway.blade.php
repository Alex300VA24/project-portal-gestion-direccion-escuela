@props([
    'module',
    'schema',
    'path',
    'description',
    'href',
    'action',
    'secondaryHref' => null,
    'secondaryAction' => null,
])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17224d">
    <title>{{ $module }} · Portal Gestión Dirección</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-informatica.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="quality-gateway-body">
    <x-portal.redes-defs />
    <main class="quality-gateway">
        <x-portal.brand :href="url('/')" variant="module" on-navy />

        <section class="quality-gateway-panel" aria-labelledby="module-title">
            <x-portal.redes-layer color="rgba(125,229,186,.10)" mask="linear-gradient(90deg, transparent, #000 45%)" />
            <div class="quality-gateway-copy">
                <h1 id="module-title">{{ $module }}</h1>
                <p>{{ $description }}</p>

                @if (session('status'))
                    <p class="quality-gateway-status" role="status">{{ session('status') }}</p>
                @endif

                {{ $slot }}

                <a class="quality-gateway-action" href="{{ $href }}">
                    <span>{{ $action }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                @if ($secondaryHref && $secondaryAction)
                    <a class="quality-gateway-secondary" href="{{ $secondaryHref }}">{{ $secondaryAction }}</a>
                @endif
            </div>

            <dl class="quality-gateway-meta">
                <div><dt>Ruta</dt><dd><code>{{ $path }}</code></dd></div>
                <div><dt>Esquema</dt><dd><code>{{ $schema }}</code></dd></div>
            </dl>
        </section>
    </main>
</body>
</html>
