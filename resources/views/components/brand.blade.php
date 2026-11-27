@props(['title' => config('portal.name'), 'subtitle' => config('portal.institution'), 'href' => null, 'showMark' => true])

<a href="{{ $href ?? route('landing') }}" {{ $attributes->class('institution-brand') }}>
    @if ($showMark)
        @if ($escudo = config('portal.images.escudo'))
            <img class="institution-brand-mark" src="{{ asset($escudo) }}" width="44" height="44" alt="">
        @else
            <span class="institution-brand-mark institution-brand-fallback" aria-hidden="true">UNT</span>
        @endif
    @endif
    <span class="institution-brand-copy">
        <strong>{{ $title }}</strong>
        @if ($subtitle)<small>{{ $subtitle }}</small>@endif
    </span>
</a>
