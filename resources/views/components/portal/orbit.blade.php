{{-- Órbita de módulos: los nodos se calculan con seno y coseno, como ring() de la referencia. --}}
@props(['inner' => ['CAL', 'INV', 'TES', 'COT']])
@php
    $catalog = config('portal.modules');
    $outer = array_values(array_diff(array_keys($catalog), $inner));
    $ring = function (array $codes, float $radius) {
        $count = count($codes);
        return collect($codes)->values()->map(function ($code, $i) use ($count, $radius) {
            $angle = (-90 + ($i * 360 / $count)) * M_PI / 180;
            return ['code' => $code, 'x' => round(50 + $radius * cos($angle), 2), 'y' => round(50 + $radius * sin($angle), 2)];
        });
    };
    $innerNodes = $ring($inner, 28);
    $outerNodes = $ring($outer, 45);
@endphp
<figure {{ $attributes->class('orbit') }} aria-label="Los 11 módulos del portal alrededor de la Dirección de Escuela" style="margin:0">
    <span class="orbit-ring"></span>
    <span class="orbit-ring is-inner"></span>
    <svg class="orbit-lines" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
        @foreach ($innerNodes as $n)<line x1="50" y1="50" x2="{{ $n['x'] }}" y2="{{ $n['y'] }}" pathLength="1"/>@endforeach
    </svg>
    <span class="orbit-wave"></span><span class="orbit-wave b"></span>
    <div class="orbit-core">
        <x-portal.redes-layer color="rgba(125,229,186,.2)" />
        <x-portal.module-icon d="M3 21h18M5 21V10M19 21V10M9 21v-6h6v6M2 10l10-6 10 6" />
        <strong>Dirección de Escuela</strong>
    </div>
    <div class="orbit-spin">
        @foreach ($innerNodes as $n)
            <div class="orbit-node is-green" style="left:{{ $n['x'] }}%;top:{{ $n['y'] }}%"><a href="#modulos" aria-label="{{ $catalog[$n['code']]['name'] }}"><x-portal.module-icon :d="$catalog[$n['code']]['icon']" /><small>{{ $n['code'] }}</small></a></div>
        @endforeach
    </div>
    <div class="orbit-spin is-outer">
        @foreach ($outerNodes as $n)
            <div class="orbit-node" style="left:{{ $n['x'] }}%;top:{{ $n['y'] }}%"><a href="#modulos" aria-label="{{ $catalog[$n['code']]['name'] }}"><x-portal.module-icon :d="$catalog[$n['code']]['icon']" /><small>{{ $n['code'] }}</small></a></div>
        @endforeach
    </div>
    <div class="orbit-float is-white"><strong>Un solo acceso</strong><small>Una cuenta, todos tus módulos</small></div>
    <div class="orbit-float is-navy"><strong>11 módulos en 4 áreas</strong><small>Según tu rol</small></div>
</figure>
