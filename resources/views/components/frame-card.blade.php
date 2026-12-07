@props(['title', 'description' => null, 'icon' => null, 'items' => []])

<article {{ $attributes->class(['institution-frame-card', 'institution-panel']) }}>
    <header class="institution-card-top">
        @if ($icon)<span class="institution-card-icon"><x-portal.module-icon :d="$icon" :size="20" /></span>@endif
        <h2>{{ $title }}</h2>
        @isset($status){{ $status }}@endisset
    </header>
    @if ($description)<p>{{ $description }}</p>@endif
    @if ($items !== [])<x-kpi-strip :items="$items" />@endif
    {{ $slot }}
    @isset($actions)<footer class="institution-actions">{{ $actions }}</footer>@endisset
</article>
