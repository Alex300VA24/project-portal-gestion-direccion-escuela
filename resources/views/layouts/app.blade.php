<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <meta name="theme-color" content="#17224d">
        <title>{{ config('portal.name', config('app.name', 'Portal EII')) }}</title>
        <link rel="icon" type="image/png" href="{{ asset('img/logo-informatica.png') }}">

        <script>
            (() => {
                const root = document.documentElement.dataset;
                try {
                    root.theme = localStorage.getItem('portal-theme') || 'light';
                    root.contrast = localStorage.getItem('portal-contrast') || 'normal';
                    root.fontSize = localStorage.getItem('portal-font-size') || 'normal';
                } catch (error) {
                    root.theme = 'light';
                    root.contrast = 'normal';
                    root.fontSize = 'normal';
                }
            })();
        </script>


        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="portal-module-body{{ $module ? ' has-module-workspace' : '' }}">
        <a class="skip-link" href="#contenido">Saltar al contenido</a>
        @if ($module)
            @include('layouts.module-workspace', ['module' => $module])
        @else
            <div class="portal-app-shell">
                @include('layouts.navigation')

                @isset($header)
                    <header class="portal-app-heading">
                        <div class="portal-app-container">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main id="contenido" class="portal-app-content" tabindex="-1">
                    {{ $slot }}
                </main>
            </div>
        @endif
        <script>
            window.portalToggleTheme = () => {
                const root = document.documentElement;
                const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
                root.dataset.theme = next;
                try { localStorage.setItem('portal-theme', next); } catch (error) {}
                return next === 'dark';
            };
        </script>
        @livewireScriptConfig
    </body>
</html>
