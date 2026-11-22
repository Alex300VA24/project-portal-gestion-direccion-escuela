@props(['title', 'icon' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4'])
<div {{ $attributes->class('empty-state') }}>
    <x-portal.module-icon :d="$icon" :size="40" />
    <h3>{{ $title }}</h3>
    <p>{{ $slot }}</p>
</div>
