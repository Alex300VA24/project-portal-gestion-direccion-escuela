{{-- Nodo de requisito (criterio, estándar, atributo). Vars: $node (RequirementMapService), $period. --}}
@php use App\Modules\Calidad\Support\Labels; @endphp
<article class="quality-node" id="req-{{ $node['id'] }}">
    <header>
        <div>
            <span class="quality-code">{{ $node['code'] }}</span>
            <span class="quality-node-type">{{ Labels::requirementType($node['type']) }}</span>
        </div>
        <div class="quality-node-states">
            @include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])
            @if ($node['verification'] !== 'verificado')@include('modules.calidad.partials.status', ['pair' => Labels::verification($node['verification'])])@endif
        </div>
    </header>
    <h3><a href="{{ route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]) }}">{{ $node['name'] }}</a></h3>
    @if ($node['text'])<p class="quality-node-text">{{ \Illuminate\Support\Str::limit($node['text'], 180) }}</p>@endif
    <ul class="quality-chips" aria-label="Indicadores vinculados">
        @forelse ($node['chips']->take(6) as $chip)
            <li>
                <a class="quality-chip is-{{ $chip['marco'] === 'EXTRA' ? 'proposed' : 'unt' }}" href="{{ route('calidad.indicators.show', ['indicador' => $chip['id'], 'periodo' => $period?->id_periodo]) }}" title="{{ $chip['marco'] === 'EXTRA' ? 'Propuesto, no oficial' : 'Origen: UNT' }} · relación {{ Labels::relation($chip['relation']) }} · {{ Labels::review($chip['review'])[0] }}">{{ $chip['code'] }}</a>
            </li>
        @empty
            <li class="quality-chip-none">Sin indicadores vinculados</li>
        @endforelse
        @if ($node['chips']->count() > 6)<li class="quality-chip-none">+{{ $node['chips']->count() - 6 }} más</li>@endif
    </ul>
    <dl class="quality-node-facts">
        <div><dt>Vínculos</dt><dd>{{ $node['links'] }}</dd></div>
        <div><dt>Con medición</dt><dd>{{ $node['measured'] }}</dd></div>
        <div><dt>Evidencias aprobadas</dt><dd>{{ $node['evidences'] }}</dd></div>
        <div><dt>Evaluación</dt><dd>{{ Labels::evaluation($node['evaluation'])[0] }}</dd></div>
    </dl>
</article>
