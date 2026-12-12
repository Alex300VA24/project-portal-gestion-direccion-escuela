{{-- Resumen de una verificación ya registrada: requiere $registrada (Revision con detalles.criterio, observaciones y rubrica).
     Se muestra con los criterios de SU versión de la rúbrica (no con la vigente). --}}
@php
    $tzDetalles = $registrada->detalles->filter(fn ($d) => $d->criterio !== null)->sortBy(fn ($d) => $d->criterio->orden);
@endphp
<section class="tz-panel">
    <div class="tz-panel-head">
        <h2>Verificación registrada</h2>
        <div class="tz-tags">
            @if ($registrada->rubrica)<span class="tz-status is-neutral">Rúbrica · versión {{ $registrada->rubrica->version }}</span>@endif
            <span class="tz-status is-{{ $registrada->conforme ? 'success' : ($registrada->referencial ? 'info' : 'warning') }}">
                {{ $registrada->referencial ? 'Referencial' : ($registrada->conforme ? 'Conforme' : 'Con observaciones') }} · {{ $registrada->revisado_en->format('d/m/Y H:i') }}
            </span>
        </div>
    </div>
    @foreach ($tzDetalles as $d)
        @php($c = $d->criterio)
        <div class="tz-rubric-row">
            <div class="tz-rubric-line">
                <b>{{ $c->orden }}</b>
                <span>{{ $c->descripcion }}</span>
                @if ($d->no_aplica)
                    <span class="tz-status is-neutral">No aplica</span>
                @elseif ($d->cumple)
                    <span class="tz-status is-success">✓ Cumple</span>
                @else
                    <span class="tz-status is-danger">✗ No cumple</span>
                @endif
            </div>
            @foreach ($registrada->observaciones->where('id_criterio', $c->id_criterio) as $o)
                <div class="tz-obsbox"><span class="tz-small"><strong>{{ $o->estado }}:</strong> {{ $o->descripcion }}</span></div>
            @endforeach
        </div>
    @endforeach
    @if ($registrada->comentario)
        <div class="tz-panel-body"><strong>Comentario:</strong> {{ $registrada->comentario }}</div>
    @endif
</section>
