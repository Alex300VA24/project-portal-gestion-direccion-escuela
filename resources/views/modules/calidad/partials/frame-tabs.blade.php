{{-- Pestañas persistentes por marco. Vars: $route (nombre de ruta con {marco}), $marco (clave activa), $withExtras. --}}
@php
    use App\Modules\Calidad\Support\Labels;
    $hints = ['UNT' => 'Institucional', 'ICACIT' => 'Acreditación · referencia', 'SINEACE' => 'Acreditación · referencia', 'EXTRA' => 'Propuestos · no oficiales'];
@endphp
<nav class="quality-frame-tabs" aria-label="Marco de calidad">
    @foreach (Labels::MARCOS as $key => $item)
        @continue($key === 'EXTRA' && ! ($withExtras ?? false))
        <a href="{{ route($route, ['marco' => $item['slug'], 'periodo' => $period?->id_periodo]) }}" @class(['is-current' => $marco === $key]) @if ($marco === $key) aria-current="page" @endif>
            <strong>{{ $item['label'] }}</strong><small>{{ $hints[$key] }}</small>
        </a>
    @endforeach
</nav>
