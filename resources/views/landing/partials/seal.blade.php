{{-- Diagrama circular con los módulos del catálogo. --}}
<div class="public-seal">
    <x-sello />
    @foreach ($modules as $code => $module)
        @php
            $angle = 2 * M_PI * $loop->index / $nodeCount - M_PI / 2;
            $x = 50 + 32 * cos($angle);
            $y = 50 + 32 * sin($angle);
        @endphp
        <a class="public-seal-node" href="#modulo-{{ strtolower($code) }}" aria-label="{{ $module['name'] }}"
            style="--node-x:{{ number_format($x, 3, '.', '') }}%;--node-y:{{ number_format($y, 3, '.', '') }}%"
            @click="openModule($event, 'modulo-{{ strtolower($code) }}')">
            <x-portal.module-icon :d="$module['icon']" :size="19" />
            <span>{{ $code }}</span>
        </a>
    @endforeach
</div>
