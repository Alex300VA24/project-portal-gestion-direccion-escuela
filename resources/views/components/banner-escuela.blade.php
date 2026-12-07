{{-- Banda decorativa: fotografía de la Escuela o, si no hay archivo, el friso de rombos. --}}
@props(['curva' => false])

@php($photo = config('portal.images.escuela'))
<div {{ $attributes->class(['is-pattern' => ! $photo]) }} aria-hidden="true">
    @if ($photo)
        <img src="{{ asset($photo) }}" alt="" width="900" height="560">
        @if ($curva)<x-curva lado="izquierda" />@endif
    @else
        <x-friso />
    @endif
</div>
