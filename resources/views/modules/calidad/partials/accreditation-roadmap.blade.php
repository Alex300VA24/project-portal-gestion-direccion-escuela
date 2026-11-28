<section class="quality-roadmap-panel" aria-labelledby="roadmap-title">
    <header class="quality-panel-heading">
        <div>
            <span class="quality-eyebrow">Ruta de trabajo interna</span>
            <h2 id="roadmap-title">Pasos y documentos para preparar el marco</h2>
            <p>Orden operativo sugerido. No declara cumplimiento ni reemplaza la evaluación del organismo competente.</p>
        </div>
    </header>
    <ol class="quality-roadmap" aria-label="Ruta de preparación documental">
        @foreach ($roadmapSteps as $step)
            <li>
                <span class="quality-roadmap-number" aria-hidden="true">{{ $loop->iteration }}</span>
                <div class="quality-roadmap-copy">
                    <h3>{{ $step['title'] }}</h3>
                    <p>{{ $step['action'] }}</p>
                    <strong>Resultado: {{ $step['output'] }}</strong>
                    <ul aria-label="Documentos de este paso">
                        @foreach ($step['documents'] as $document)<li><x-calidad.icon name="document" />{{ $document }}</li>@endforeach
                    </ul>
                </div>
            </li>
        @endforeach
    </ol>
</section>
