@props(['code', 'title', 'description', 'icon', 'href' => null, 'label' => 'Ingresar', 'nested' => false])

<article {{ $attributes->class(['institution-module-card', 'institution-panel']) }}>
    <div class="institution-card-top">
        <span class="institution-card-icon"><x-portal.module-icon :d="$icon" :size="20" /></span>
        <span class="institution-module-code">{{ $code }}</span>
    </div>
    <div>
        @if ($nested)<h4>{{ $title }}</h4>@else<h3>{{ $title }}</h3>@endif
        <p>{{ $description }}</p>
    </div>
    @if ($href !== null)
        <x-btn :href="$href" variant="compact" :aria-label="$label.' a '.$title">
            {{ $label }}
            {{ $linkIcon ?? '' }}
        </x-btn>
    @endif
    {{ $slot }}
</article>
