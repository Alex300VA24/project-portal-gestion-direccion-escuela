@props(['title' => null, 'count' => 0, 'legend' => []])

<div {{ $attributes->class('institution-empty') }}>
    <span class="institution-empty-ring" aria-hidden="true">{{ $count }}</span>
    <div>
        @if ($title)<strong>{{ $title }}</strong>@endif
        @if ($legend !== [])
            <ul class="institution-empty-legend">
                @foreach ($legend as $label)<li>{{ $label }}</li>@endforeach
            </ul>
        @endif
        <div class="institution-empty-message">{{ $slot }}</div>
    </div>
</div>
