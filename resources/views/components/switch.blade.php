@props(['label', 'checked' => false])

<button type="button" role="switch" aria-checked="{{ $checked ? 'true' : 'false' }}"
    {{ $attributes->class('institution-switch') }}>
    <span>{{ $label }}</span>
    <span class="institution-switch-track" aria-hidden="true"></span>
</button>
