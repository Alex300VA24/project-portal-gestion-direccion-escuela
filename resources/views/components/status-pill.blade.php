@props(['tone' => 'neutral'])

<span {{ $attributes->class(['institution-status', 'institution-status--'.$tone]) }}>{{ $slot }}</span>
