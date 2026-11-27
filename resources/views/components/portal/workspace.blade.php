@props(['title', 'role' => null])

@php
    $navigation = [['items' => [
        ['label' => 'Inicio', 'route' => 'dashboard', 'iconName' => 'home'],
        ['label' => 'Mis módulos', 'route' => 'portal.modules', 'iconName' => 'modules'],
    ]]];
@endphp

<x-app.shell :title="$title" :navigation="$navigation" :role="$role" reading-controls collapsible-navigation
    :breadcrumbs="[['label' => 'Portal', 'href' => route('dashboard')], ['label' => $title]]"
    :attributes="$attributes->class('portal-home')">
    {{ $slot }}
</x-app.shell>
