@props(['title' => null, 'description' => null, 'titleOnly' => false])

@if ($titleOnly)
    <h1 {{ $attributes }}>{{ $title ?? $slot }}</h1>
@else
<header {{ $attributes->class('institution-page-header') }}>
    <div>
        @isset($beforeTitle){{ $beforeTitle }}@endisset
        <h1>{{ $heading ?? $title }}</h1>
        @if ($description)<p>{{ $description }}</p>@endif
        {{ $slot }}
    </div>
    @if (isset($actions))<div {{ $actions->attributes->class('institution-actions') }}>{{ $actions }}</div>@endif
</header>
@endif
