{{-- Barras horizontales. Props: items [[etiqueta, valor, tono, (total opcional)]], caption, suffix. --}}
@props(['items', 'caption' => null, 'suffix' => ''])
@php $max = max(1, collect($items)->map(fn ($i) => $i[3] ?? $i[1])->max()); @endphp
<figure {{ $attributes->class(['q-chart', 'q-bars']) }}>
    @if ($caption)<strong>{{ $caption }}</strong>@endif
    <ul>
        @foreach ($items as $item)
            @php [$label, $value, $tone] = $item; $scale = $item[3] ?? $max; @endphp
            <li>
                <span>{{ $label }}</span>
                <div class="q-bar" role="img" aria-label="{{ $label }}: {{ $value }}{{ $suffix }}"><i class="is-{{ $tone }}" style="width: {{ $scale > 0 ? min(100, round($value / $scale * 100, 1)) : 0 }}%"></i></div>
                <b>{{ $value }}{{ $suffix }}</b>
            </li>
        @endforeach
    </ul>
    <details class="q-chart-data">
        <summary>Ver datos</summary>
        <div><table>
            <caption>{{ $caption ?: 'Datos del gráfico' }}</caption>
            <thead><tr><th scope="col">Indicador</th><th scope="col">Valor</th></tr></thead>
            <tbody>@foreach ($items as $item)<tr><th scope="row">{{ $item[0] }}</th><td>{{ $item[1] }}{{ $suffix }}</td></tr>@endforeach</tbody>
        </table></div>
    </details>
</figure>
