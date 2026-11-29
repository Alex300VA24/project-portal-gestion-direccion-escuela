{{-- Marca de agua: sello con la fachada de la sede central de la Universidad. --}}
@php($ringId = 'sede-'.\Illuminate\Support\Str::uuid())
<svg {{ $attributes->class('sello-sede') }} viewBox="0 0 400 400" aria-hidden="true" focusable="false">
    <defs><path id="{{ $ringId }}" d="M200 36a164 164 0 1 1 0 328 164 164 0 1 1 0-328"/></defs>
    <circle cx="200" cy="200" r="194"/>
    <circle cx="200" cy="200" r="145"/>
    <circle cx="200" cy="200" r="134" stroke-dasharray="1 9"/>
    <path d="M92 270h216M102 270v-62h58v62M240 270v-62h58v62M160 270V176h80v94M154 176h92L200 146ZM200 146v-40M200 106h26v14h-26M188 270v-34a12 12 0 0 1 24 0v34M114 224v22M130 224v22M146 224v22M254 224v22M270 224v22M286 224v22M174 190v22M200 190v22M226 190v22M102 200h58M240 200h58M80 282h240"/>
    <text><textPath href="#{{ $ringId }}" textLength="1020">UNIVERSIDAD NACIONAL DE TRUJILLO · FACULTAD DE INGENIERÍA ·</textPath></text>
</svg>
