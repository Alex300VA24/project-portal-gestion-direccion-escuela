@props(['items'])

<dl {{ $attributes->class(['institution-kpi-strip', 'institution-panel']) }}>
    @foreach ($items as $item)
        <div @class(['institution-kpi-featured' => $item['featured'] ?? false])>
            <dt>{{ $item['label'] }}</dt>
            <dd>{{ $item['value'] }}@isset($item['total'])<span> / {{ $item['total'] }}</span>@endisset</dd>
        </div>
    @endforeach
</dl>
