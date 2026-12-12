{{-- Criterios de una versión publicada, agrupados por sección (solo lectura). Requiere: $criterios (activos, por orden). --}}
<section class="tz-panel">
    <div class="tz-panel-head"><h2>Criterios</h2><span class="tz-muted tz-small">Cada criterio se marca «cumple» o «no cumple»; algunos admiten «no aplica».</span></div>
    @forelse ($criterios->groupBy('seccion') as $seccion => $grupo)
        <div class="tz-rubric-sec">{{ $seccion }}</div>
        @foreach ($grupo as $c)
            <div class="tz-rubric-row">
                <div class="tz-rubric-line">
                    <b>{{ $c->orden }}</b>
                    <span>{{ $c->descripcion }}</span>
                    <div class="tz-tags">
                        <span class="tz-status is-{{ $c->aplica_a === 'Ambas' ? 'neutral' : 'info' }}">{{ $c->aplica_a === 'Ambas' ? 'Proyecto y Tesis' : 'Solo '.$c->aplica_a }}</span>
                        @if ($c->permite_no_aplica)<span class="tz-status is-neutral">Admite «no aplica»</span>@endif
                    </div>
                </div>
            </div>
        @endforeach
    @empty
        @include('modules.tesis-proyecto-tesis.partials.vacio', ['titulo' => 'Esta versión no tiene criterios'])
    @endforelse
</section>
