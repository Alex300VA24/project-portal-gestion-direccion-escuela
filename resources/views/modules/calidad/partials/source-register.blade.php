<section class="quality-panel quality-source-register" aria-labelledby="source-title">
    <header class="quality-panel-heading">
        <div>
            <span class="quality-eyebrow">Trazabilidad normativa</span>
            <h2 id="source-title">Fuentes usadas y alcance</h2>
            <p>La procedencia indica qué se puede tomar como norma y qué sigue siendo análisis preliminar.</p>
        </div>
    </header>
    <div class="quality-source-grid">
        @foreach ($roadmapSources as $source)
            <article>
                <div class="quality-source-head">
                    <span class="quality-source-type">{{ $source['type'] }}</span>
                    <span class="quality-source-status is-{{ $source['tone'] }}">{{ $source['status'] }}</span>
                </div>
                <h3>{{ $source['name'] }}</h3>
                <p><strong>Uso:</strong> {{ $source['use'] }}</p>
                <p class="quality-source-note">{{ $source['note'] }}</p>
                @if ($source['url'])
                    <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">Abrir fuente oficial <span aria-hidden="true">↗</span></a>
                @endif
            </article>
        @endforeach
    </div>
</section>
