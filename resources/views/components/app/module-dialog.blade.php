@props(['current', 'modules', 'role'])

<dialog id="institution-module-dialog" class="institution-reading-dialog institution-module-dialog"
    aria-labelledby="institution-module-dialog-title"
    x-data @portal-open-module-dialog.window="$el.showModal()" @click.self="$el.close()">
    <div class="institution-reading-panel">
        <header>
            <h2 id="institution-module-dialog-title">Cambiar de módulo</h2>
            <x-btn variant="icon" @click="$el.closest('dialog').close()" aria-label="Cerrar" autofocus>
                <x-portal.module-icon d="m6 6 12 12M18 6 6 18" :size="20" />
            </x-btn>
        </header>
        @if ($role)
            <p class="institution-module-dialog-role">Rol activo: <strong>{{ $role }}</strong></p>
        @endif
        <ul class="institution-module-options">
            @forelse ($modules as $option)
                <li>
                    @if ($option['name'] === $current)
                        <span class="institution-module-option" aria-current="true">
                            <x-portal.module-icon :d="$option['icon']" :size="20" />
                            <span>{{ $option['name'] }} <small>Módulo actual</small></span>
                        </span>
                    @else
                        <a class="institution-module-option" href="{{ $option['url'] }}">
                            <x-portal.module-icon :d="$option['icon']" :size="20" />
                            <span>{{ $option['name'] }}</span>
                            <x-portal.module-icon d="M5 12h14m-6-6 6 6-6 6" :size="17" />
                        </a>
                    @endif
                </li>
            @empty
                <li>Tu cuenta no tiene módulos habilitados en el portal.</li>
            @endforelse
        </ul>
    </div>
</dialog>
