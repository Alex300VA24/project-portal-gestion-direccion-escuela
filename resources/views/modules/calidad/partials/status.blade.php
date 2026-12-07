{{-- Estado con texto y tono. Uso: @include('modules.calidad.partials.status', ['pair' => Labels::nodeState($key)]) --}}
<span class="quality-status is-{{ $pair[1] }}">{{ $pair[0] }}</span>
