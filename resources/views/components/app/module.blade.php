@props([
    'code',
    'navigation' => [],
    'home' => null,
    'title' => null,
    'page' => null,
    'parentPage' => null,
    'role' => null,
    'brandSubtitle' => null,
    'footerLinks' => [],
    'readingControls' => true,
    'htmlModule' => null,
    'privatePage' => false,
])

@inject('portalAccess', 'App\Services\Portal\PortalAccessService')

@php
    $module = config('portal.modules.'.$code);
    $home ??= route($module['route']);
    $portalHome = route(auth()->check() ? 'dashboard' : 'landing');
    $breadcrumbs = [
        ['label' => 'Portal', 'href' => $portalHome],
        ['label' => $module['name'], 'href' => $home],
    ];
    if ($parentPage) $breadcrumbs[] = $parentPage;
    if ($page && $page !== $module['name']) $breadcrumbs[] = ['label' => $page];

    if (!$role && ($user = auth()->user())) {
        $activeRole = $portalAccess->activeRole($user, session('portal.active_role'));
        $role = $activeRole ? $portalAccess->label($activeRole) : 'Usuario institucional';
    }
@endphp

<x-app.shell :module="$module['name']" :module-code="$code" :title="$title ?? $module['name']"
    :home="$home" :navigation="$navigation" :breadcrumbs="$breadcrumbs" :role="$role"
    collapsible-navigation :module-description="$module['desc']"
    :brand-subtitle="$brandSubtitle" :footer-links="$footerLinks" :reading-controls="$readingControls"
    :html-module="$htmlModule" :private-page="$privatePage" :attributes="$attributes->class('institution-module')">
    @isset($topbarActions)
        <x-slot:topbarActions>{{ $topbarActions }}</x-slot:topbarActions>
    @endisset
    @isset($accountLinks)
        <x-slot:accountLinks>{{ $accountLinks }}</x-slot:accountLinks>
    @endisset
    {{ $slot }}
</x-app.shell>
