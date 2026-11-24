{{-- Nodo de requisito (criterio, estándar, atributo). Vars: $node (RequirementMapService), $period. --}}
@php
    use App\Modules\Calidad\Support\Labels;
    $url = route('calidad.requirements.show', ['requisito' => $node['id'], 'periodo' => $period?->id_periodo]);
    $tone = Labels::nodeState($node['state'])[1];
    $icon = match ($node['type']) { 'criterio' => 'target', 'estandar' => 'award', 'atributo' => 'user', default => 'shield' };
@endphp
<article class="q-card" id="req-{{ $node['id'] }}">
    <div class="q-card-head">
        <span class="q-tile is-{{ in_array($tone, ['success', 'warning', 'danger']) ? $tone : 'neutral' }}"><x-calidad.icon :name="$icon" /></span>
        <div><span class="quality-code">{{ $node['code'] }}</span><h3><a href="{{ $url }}">{{ $node['name'] }}</a></h3></div>
    </div>
    <div class="quality-node-states">
        @include('modules.calidad.partials.status', ['pair' => Labels::nodeState($node['state'])])
        @if ($node['verification'] !== 'verificado')@include('modules.calidad.partials.status', ['pair' => Labels::verification($node['verification'])])@endif
    </div>
    <div class="q-stats">
        @include('modules.calidad.partials.stat', ['icon' => 'link', 'value' => $node['links'], 'label' => 'Vínculos'])
        @include('modules.calidad.partials.stat', ['icon' => 'indicator', 'value' => $node['measured'], 'label' => 'Medidos', 'tone' => $node['measured'] > 0 ? 'success' : 'neutral'])
        @include('modules.calidad.partials.stat', ['icon' => 'evidence', 'value' => $node['evidences'], 'label' => 'Evidencias', 'tone' => $node['evidences'] > 0 ? 'success' : 'neutral'])
    </div>
    <div class="q-card-foot">
        <a href="{{ $url }}">Abrir<x-calidad.icon name="chevron" /></a>
        <x-calidad.detail :title="$node['name']" :eyebrow="$node['code'].' · '.Labels::requirementType($node['type'])" label="Ver detalle" compact>
            @if ($node['text'])<p>{{ $node['text'] }}</p>@endif
            <dl>
                <div><dt>Evaluación</dt><dd>{{ Labels::evaluation($node['evaluation'])[0] }}</dd></div>
                <div><dt>Vínculos</dt><dd>{{ $node['links'] }}</dd></div>
                <div><dt>Con medición</dt><dd>{{ $node['measured'] }}</dd></div>
                <div><dt>Evidencias aprobadas</dt><dd>{{ $node['evidences'] }}</dd></div>
            </dl>
            <div>
                <strong>Indicadores vinculados</strong>
                <ul class="quality-chips" aria-label="Indicadores vinculados">
                    @forelse ($node['chips'] as $chip)
                        <li><a class="quality-chip is-{{ $chip['marco'] === 'EXTRA' ? 'proposed' : 'unt' }}" href="{{ route('calidad.indicators.show', ['indicador' => $chip['id'], 'periodo' => $period?->id_periodo]) }}" title="{{ $chip['marco'] === 'EXTRA' ? 'Propuesto, no oficial' : 'Origen: UNT' }} · relación {{ Labels::relation($chip['relation']) }} · {{ Labels::review($chip['review'])[0] }}">{{ $chip['code'] }}</a></li>
                    @empty
                        <li class="quality-chip-none">Sin indicadores vinculados</li>
                    @endforelse
                </ul>
            </div>
        </x-calidad.detail>
    </div>
</article>
