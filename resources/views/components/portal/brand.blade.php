@props(['variant' => 'landing', 'href' => null, 'onNavy' => false])
@php($escudo = config('portal.images.escudo'))
<a href="{{ $href ?? route('landing') }}" {{ $attributes->class(['portal-brand', 'is-'.$variant, 'on-navy' => $onNavy]) }} aria-label="{{ config('portal.name') }}, inicio">
    <span class="portal-brand-mark">
        <x-portal.redes-layer color="rgba(125,229,186,.22)" />
        @if ($escudo)<img src="{{ asset($escudo) }}" alt="">@else<span>EII</span>@endif
    </span>
    <span class="portal-brand-copy">
        <strong>{{ config('portal.name') }}</strong>
        <small>{{ config('portal.institution') }}</small>
    </span>
</a>
