@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@php($classes = ['institution-btn', 'institution-btn--'.$variant])
@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
