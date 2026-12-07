@props(['module', 'code' => null, 'description' => null, 'navigation'])

@php
    $help = $code ? config("ayuda.{$code}") : null;
    $visible = collect($navigation)->flatMap(fn ($group) => $group['items'] ?? [])->pluck('label');
    $guides = collect($help['guias'] ?? [])->filter(fn ($guide) => $visible->contains($guide['seccion'])
        && (!isset($guide['permiso']) || auth()->user()?->can($guide['permiso'])));
@endphp

<dialog id="institution-help-dialog" class="institution-reading-dialog institution-module-dialog"
    aria-labelledby="institution-help-title"
    x-data @portal-open-help-dialog.window="$el.showModal()" @click.self="$el.close()">
    <div class="institution-reading-panel">
        <header>
            <h2 id="institution-help-title">Ayuda de {{ $module }}</h2>
            <x-btn variant="icon" @click="$el.closest('dialog').close()" aria-label="Cerrar" autofocus>
                <x-app.icon name="close" :size="20" />
            </x-btn>
        </header>
        @if ($summary = $help['resumen'] ?? $description)<p>{{ $summary }}</p>@endif
        @if ($guides->isNotEmpty())
            <div class="institution-help-sections">
                <h3>¿Cómo hago…?</h3>
                @foreach ($guides as $guide)
                    <details class="institution-help-guide">
                        <summary><x-app.icon name="arrow" :size="16" /> {{ $guide['titulo'] }}</summary>
                        <ol>
                            @foreach ($guide['pasos'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </details>
                @endforeach
            </div>
        @elseif ($visible->isNotEmpty() && auth()->check())
            <div class="institution-help-sections">
                <h3>Secciones disponibles</h3>
                <ul>
                    @foreach ($visible->unique() as $label)
                        <li>{{ $label }}</li>
                    @endforeach
                </ul>
            </div>
        @elseif (!auth()->check())
            <p>Inicia sesión para ver las guías de las tareas disponibles según tu rol.</p>
        @endif
        @auth
            <p>Usa el menú lateral para cambiar de sección. En el encabezado verás la sección en la que estás.</p>
            <x-btn :href="route('portal.help')" variant="secondary">
                <x-app.icon name="book" /> Guía del portal
            </x-btn>
        @endauth
    </div>
</dialog>
