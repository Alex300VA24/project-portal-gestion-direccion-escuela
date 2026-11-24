{{-- Dona SVG. Props: segments [[etiqueta, valor, tono]], center (texto grande), caption (texto corto). --}}
@props(['segments', 'center' => null, 'caption' => null])
@php
    $total = max(0, array_sum(array_column($segments, 1)));
    $r = 15.915; $offset = 25;
@endphp
<figure {{ $attributes->class(['q-chart', 'q-donut']) }}>
    <svg viewBox="0 0 42 42" role="img" aria-label="{{ $caption }}: {{ collect($segments)->map(fn ($s) => $s[0].' '.$s[1])->implode(', ') }}">
        <circle class="q-donut-track" cx="21" cy="21" r="{{ $r }}"/>
        @if ($total > 0)
            @foreach ($segments as [$label, $value, $tone])
                @continue($value <= 0)
                @php $len = $value / $total * 100; $gap = $len < 100 ? .8 : 0; @endphp
                <circle class="q-seg is-{{ $tone }}" cx="21" cy="21" r="{{ $r }}" stroke-dasharray="{{ round(max($len - $gap, .1), 2) }} {{ round(100 - $len + $gap, 2) }}" stroke-dashoffset="{{ round($offset, 2) }}"/>
                @php $offset -= $len; @endphp
            @endforeach
        @endif
        <text x="21" y="23.5" text-anchor="middle" class="q-donut-num">{{ $center ?? $total }}</text>
    </svg>
    <figcaption>
        @if ($caption)<strong>{{ $caption }}</strong>@endif
        <ul>@foreach ($segments as [$label, $value, $tone])<li><i class="q-dot is-{{ $tone }}"></i><span>{{ $label }}</span><b>{{ $value }}</b></li>@endforeach</ul>
    </figcaption>
</figure>
