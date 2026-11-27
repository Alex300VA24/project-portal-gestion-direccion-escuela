@props([
    'code',
    'schema',
    'path',
    'description',
    'href',
    'action',
    'secondaryHref' => null,
    'secondaryAction' => null,
])

@php
    $module = config('portal.modules.'.$code);
    $navigation = [['items' => [[
        'route' => $module['route'],
        'label' => 'Inicio',
        'icon' => $module['icon'],
    ]]]];
@endphp

<x-app.module :code="$code" :navigation="$navigation">
    <x-page-header :title="$module['name']" :description="$description" />

    <section class="institution-panel institution-module-entry" aria-label="Acceso al módulo">
        @if (session('status'))
            <p class="institution-notice" role="status">{{ session('status') }}</p>
        @endif
        {{ $slot }}
        <div class="institution-actions">
            <x-btn :href="$href">{{ $action }}</x-btn>
            @if ($secondaryHref && $secondaryAction)
                <x-btn :href="$secondaryHref" variant="secondary">{{ $secondaryAction }}</x-btn>
            @endif
        </div>
        <dl class="institution-entry-meta">
            <div><dt>Ruta</dt><dd><code>{{ $path }}</code></dd></div>
            <div><dt>Esquema</dt><dd><code>{{ $schema }}</code></dd></div>
        </dl>
    </section>
</x-app.module>
