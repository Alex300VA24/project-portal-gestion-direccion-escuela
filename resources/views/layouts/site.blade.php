<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'Portal institucional para la gestión de la Dirección de Escuela de Ingeniería Informática.')">
    <title>@yield('title', config('portal.name'))</title>
    @if ($escudo = config('portal.images.escudo'))
        <link rel="icon" href="{{ asset($escudo) }}">
    @endif
    @include('components.app.reading-preferences')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="@yield('site-body-class', 'site-body') @yield('body-class')">
    @section('site-pattern')
        <x-portal.redes-defs />
    @show
    @yield('body')
    <x-app.wait />
@livewireScriptConfig
</body>
</html>
