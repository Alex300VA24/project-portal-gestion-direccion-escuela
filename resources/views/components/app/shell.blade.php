@props([
    'title' => config('portal.name'),
    'module' => null,
    'moduleCode' => null,
    'navigation' => [],
    'footerLinks' => [],
    'breadcrumbs' => [],
    'home' => null,
    'role' => null,
    'collapsibleNavigation' => false,
    'moduleDescription' => null,
    'brandSubtitle' => null,
    'readingControls' => false,
    'htmlModule' => null,
    'privatePage' => false,
])

@inject('portalAccess', 'App\Services\Portal\PortalAccessService')

@php
    $moduleRole = $module && auth()->check()
        ? $portalAccess->activeRole(auth()->user(), session('portal.active_role'))
        : null;
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($htmlModule) data-modulo="{{ $htmlModule }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($privatePage)
        <meta name="robots" content="noindex, nofollow">
        <meta name="referrer" content="no-referrer">
    @endif
    <title>{{ $title === config('portal.name') ? $title : $title.' · '.config('portal.name') }}</title>
    @if ($escudo = config('portal.images.escudo'))
        <link rel="icon" href="{{ asset($escudo) }}">
    @endif
    @include('components.app.reading-preferences')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body {{ $attributes->class('institution-page') }}>
    <x-app.loaders />
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <div class="institution-shell">
        <x-app.sidebar :module="$module" :navigation="$navigation" :footer-links="$footerLinks" :home="$home"
            :collapsible="$collapsibleNavigation" :subtitle="$brandSubtitle">
            @isset($sidebarExtra){{ $sidebarExtra }}@endisset
        </x-app.sidebar>
        <div class="institution-shell-main">
            <x-app.topbar :breadcrumbs="$breadcrumbs" :role="$role" :reading-controls="$readingControls">
                @isset($topbarActions){{ $topbarActions }}@endisset
                @isset($accountLinks)
                    <x-slot:accountLinks>{{ $accountLinks }}</x-slot:accountLinks>
                @endisset
            </x-app.topbar>
            <div class="institution-content-scroll">
                <main id="contenido" class="institution-content" tabindex="-1">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </div>
    @if ($readingControls)
        <x-app.reading-dialog />
    @endif
    @if ($module)
        <x-app.help-dialog :module="$module" :code="$moduleCode" :description="$moduleDescription" :navigation="$navigation" />
    @endif
    @auth
        <x-app.profile-dialog :user="auth()->user()" />
    @endauth
    @if ($module && auth()->check())
        <x-app.module-dialog :current="$module"
            :modules="$moduleRole ? $portalAccess->modulesFor($moduleRole) : []"
            :role="$moduleRole ? $portalAccess->label($moduleRole) : null" />
    @endif
    @livewireScriptConfig
    @stack('scripts')
</body>
</html>
