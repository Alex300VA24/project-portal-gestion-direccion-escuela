@props(['decorative' => false])

@php($ringId = 'sello-'.\Illuminate\Support\Str::uuid())
<svg {{ $attributes->class('institution-seal') }} viewBox="0 0 400 400" focusable="false"
    @if ($decorative) aria-hidden="true" @else role="img" aria-label="Sello de la Dirección de Escuela de Ingeniería Informática, UNT" @endif>
    <defs>
        <path id="{{ $ringId }}" d="M200 31a169 169 0 1 1 0 338 169 169 0 1 1 0-338"/>
    </defs>
    <circle class="institution-seal-ring" cx="200" cy="200" r="192"/>
    <circle class="institution-seal-ring" cx="200" cy="200" r="181"/>
    <circle class="institution-seal-dots" cx="200" cy="200" r="151"/>
    <circle class="institution-seal-core" cx="200" cy="200" r="73"/>
    <svg class="institution-seal-friso" x="149" y="180" width="102" height="12">
        <x-friso />
    </svg>
    <text class="institution-seal-text"><textPath href="#{{ $ringId }}" textLength="1060">UNIVERSIDAD NACIONAL DE TRUJILLO · ESCUELA DE INGENIERÍA INFORMÁTICA · DIRECCIÓN DE ESCUELA · </textPath></text>
    <text class="institution-seal-label" x="200" y="214" text-anchor="middle">Dirección</text>
    <text class="institution-seal-label" x="200" y="234" text-anchor="middle">de Escuela</text>
</svg>
