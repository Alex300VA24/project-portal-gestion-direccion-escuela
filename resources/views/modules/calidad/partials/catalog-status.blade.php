{{-- Estado de carga del catálogo de un marco. Var: $info (elemento de FrameworkService::catalogStatus()). --}}
@php use App\Modules\Calidad\Support\Labels; @endphp
@if (! empty($info))
    <section class="quality-catalog" aria-label="Estado del catálogo {{ $info['label'] }}">
        <header>
            <div>
                <strong>{{ $info['edicion'] ?? 'Sin versión registrada' }}</strong>
                @if (! empty($info['norma']))<small>{{ $info['norma'] }}</small>@endif
            </div>
            @include('modules.calidad.partials.status', ['pair' => Labels::verification($info['verificacion'] ?? null)])
        </header>
        <dl class="quality-meters">
            @foreach ($info['items'] as $item)
                @php $pct = $item['expected'] > 0 ? min(100, round(($item['loaded'] / $item['expected']) * 100)) : 0; @endphp
                <div>
                    <dt>{{ $item['label'] }}</dt>
                    <dd><b>{{ $item['loaded'] }}</b> de {{ $item['expected'] }} cargados · <b>{{ $item['verified'] }}</b> verificados</dd>
                    <div class="quality-meter" role="img" aria-label="{{ $item['label'] }}: {{ $item['loaded'] }} de {{ $item['expected'] }} cargados"><i style="width: {{ $pct }}%"></i></div>
                </div>
            @endforeach
        </dl>
        @unless ($info['complete'])
            <p class="quality-catalog-note"><strong>Catálogo parcial.</strong> {{ $info['notas'] ?? 'Faltan elementos oficiales por cargar y verificar.' }} @if ($info['pendientes'] > 0)Pendientes abiertos: {{ $info['pendientes'] }}.@endif</p>
        @endunless
        @if (! empty($info['url']))<a class="quality-source-link" href="{{ $info['url'] }}" target="_blank" rel="noopener noreferrer">Fuente oficial de referencia</a>@endif
    </section>
@endif
