{{-- Borde curvo institucional con filo dorado. lado="izquierda" lo refleja. --}}
@props(['lado' => 'derecha'])

<svg {{ $attributes->class(['id-curve', 'id-curve--'.$lado]) }} viewBox="0 0 100 900" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    @if ($lado === 'izquierda')
        <path class="id-curve-fill" d="M0 0H45C5 220 40 400 75 560C100 690 85 800 30 900H0Z"/>
        <path class="id-curve-line" d="M45 0C5 220 40 400 75 560C100 690 85 800 30 900"/>
    @else
        <path class="id-curve-fill" d="M100 0H55C95 220 60 400 25 560C0 690 15 800 70 900H100Z"/>
        <path class="id-curve-line" d="M55 0C95 220 60 400 25 560C0 690 15 800 70 900"/>
    @endif
</svg>
