@props(['title', 'role' => null])

@inject('portalAccess', 'App\Services\Portal\PortalAccessService')

@php
    $navigation = [['label' => 'Principal', 'items' => [
        ['label' => 'Inicio', 'route' => 'dashboard', 'iconName' => 'home'],
        ['label' => 'Mis módulos', 'route' => 'portal.modules', 'iconName' => 'modules'],
    ]]];
    $user = auth()->user();
    $roles = $portalAccess->rolesFor($user);
    $activeRole = $portalAccess->activeRole($user, session('portal.active_role'));
@endphp

<x-app.shell :title="$title" :navigation="$navigation" :role="$role" reading-controls collapsible-navigation
    :breadcrumbs="[['label' => 'Portal', 'href' => route('dashboard')], ['label' => $title]]"
    :attributes="$attributes->class('portal-home')">
    <x-slot:sidebarExtra>
        @foreach ($roles as $item)
            <div class="institution-nav-group portal-nav-modules" x-data="{ current: @js($activeRole) }"
                @portal-role-changed.window="current = $event.detail.role"
                x-show="current === @js($item)" @if ($item !== $activeRole) x-cloak @endif>
                <p>Módulos del rol</p>
                @foreach ($portalAccess->modulesFor($item) as $module)
                    <a href="{{ $module['url'] }}">
                        <x-portal.module-icon :d="$module['icon']" :size="18" />
                        <span class="institution-nav-label">{{ $module['name'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </x-slot:sidebarExtra>
    {{ $slot }}
</x-app.shell>
