{{-- Línea de tendencia. Props: points [[etiqueta, valor]], target (opcional), unit, caption. --}}
@props(['points', 'target' => null, 'unit' => '', 'caption' => null])
@php
    $vals = array_map(fn ($p) => (float) $p[1], $points);
    $n = count($vals);
    $extra = $target !== null ? [(float) $target] : [];
    $hi = max(array_merge($vals, $extra, [1])); $lo = min(array_merge($vals, $extra, [0]));
    $span = max($hi - $lo, 1e-9);
    $x = fn ($i) => $n > 1 ? 8 + $i * (184 / ($n - 1)) : 100;
    $y = fn ($v) => 52 - (($v - $lo) / $span) * 44;
    $line = collect($vals)->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->implode(' ');
@endphp
<figure {{ $attributes->class(['q-chart', 'q-trend']) }}>
    @if ($caption)<strong>{{ $caption }}</strong>@endif
    <svg viewBox="0 0 200 64" role="img" aria-label="{{ $caption }}: {{ collect($points)->map(fn ($p) => $p[0].' '.$p[1].$unit)->implode(', ') }}" preserveAspectRatio="none">
        <line class="q-grid" x1="8" x2="192" y1="52" y2="52"/>
        @if ($target !== null)<line class="q-target" x1="8" x2="192" y1="{{ round($y((float) $target), 1) }}" y2="{{ round($y((float) $target), 1) }}"/>@endif
        @if ($n > 1)<polyline class="q-line" points="{{ $line }}"/>@endif
        @foreach ($vals as $i => $v)<circle class="q-pt" cx="{{ round($x($i), 1) }}" cy="{{ round($y($v), 1) }}" r="2.6"/>@endforeach
    </svg>
    <div class="q-trend-axis">@foreach ($points as $p)<span>{{ $p[0] }}</span>@endforeach</div>
    @if ($target !== null)<small><i class="q-dot is-target"></i>Meta {{ $target }}{{ $unit }}</small>@endif
    <details class="q-chart-data">
        <summary>Ver datos</summary>
        <div><table>
            <caption>{{ $caption ?: 'Datos de tendencia' }}</caption>
            <thead><tr><th scope="col">Periodo</th><th scope="col">Resultado</th>@if ($target !== null)<th scope="col">Meta</th>@endif</tr></thead>
            <tbody>@foreach ($points as $point)<tr><th scope="row">{{ $point[0] }}</th><td>{{ $point[1] }}{{ $unit }}</td>@if ($target !== null)<td>{{ $target }}{{ $unit }}</td>@endif</tr>@endforeach</tbody>
        </table></div>
    </details>
</figure>
