<div role="note" {{ $attributes->class(['institution-notice', 'institution-panel']) }}>
    <x-portal.module-icon d="M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 11v5m0-8h.01" :size="22" />
    <div>{{ $slot }}</div>
    @isset($actions)<div class="institution-actions">{{ $actions }}</div>@endisset
</div>
