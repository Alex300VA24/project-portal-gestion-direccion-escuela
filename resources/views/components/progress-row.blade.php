@props(['label', 'value', 'total', 'segmented' => false, 'segments' => null, 'accessibleLabel' => null])

@php($ratio = $total > 0 ? min(100, max(0, 100 * $value / $total)) : 0)
<div {{ $attributes->class('institution-progress-row') }}>
    <div class="institution-card-top" aria-hidden="true"><span>{{ $label }}</span><span>{{ $value }} / {{ $total }}</span></div>
    <div @class(['institution-progress-track', 'is-segmented' => $segmented && $total > 0])
        role="img" aria-label="{{ $accessibleLabel ?? $label.': '.$value.' de '.$total }}">
        @if ($segmented && $total > 0)
            @for ($segment = 0; $segment < $total; $segment++)
                <span @class(['is-filled' => $segments[$segment] ?? ($segment < $value)])></span>
            @endfor
        @else
            <span class="is-filled" style="inline-size: {{ $ratio }}%"></span>
        @endif
    </div>
</div>
