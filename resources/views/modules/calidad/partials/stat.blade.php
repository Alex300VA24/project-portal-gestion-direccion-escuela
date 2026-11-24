{{-- Cifra con icono. Vars: $icon, $value, $label, $tone (opcional). --}}
<div class="q-stat is-{{ $tone ?? 'neutral' }}" title="{{ $label }}">
    <x-calidad.icon :name="$icon" /><b>{{ $value }}</b><span>{{ $label }}</span>
</div>
