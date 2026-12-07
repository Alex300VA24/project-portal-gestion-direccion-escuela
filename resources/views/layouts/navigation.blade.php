<nav x-data="{ open: false, dark: document.documentElement.dataset.theme === 'dark' }" class="portal-app-nav" aria-label="Navegación principal" @keydown.escape.window="open = false">
    <div class="portal-app-container portal-app-nav-inner">
        <div class="portal-app-nav-primary">
            <x-portal.brand :href="route('dashboard')" variant="module" />
            <a class="portal-app-nav-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                Módulos
            </a>
        </div>

        <div class="portal-app-nav-actions">
            <button class="portal-app-icon-button" type="button" @click="dark = window.portalToggleTheme()" :aria-label="dark ? 'Usar tema claro' : 'Usar tema oscuro'" :aria-pressed="dark.toString()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>
            </button>

            <div class="portal-app-user-desktop">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="portal-app-user-trigger" type="button">
                            <span class="portal-app-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(Auth::user()->name, 0, 2)) }}</span>
                            <span class="portal-app-user-copy"><strong>{{ Auth::user()->name }}</strong><small>{{ config('portal.roles.'.Auth::user()->getRoleNames()->first().'.label', 'Usuario institucional') }}</small></span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Mi perfil
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                Cerrar sesión
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <button class="portal-app-icon-button portal-app-menu-button" type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="portal-mobile-navigation" :aria-label="open ? 'Cerrar navegación' : 'Abrir navegación'">
                <svg x-show="!open" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-cloak x-show="open" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    <div id="portal-mobile-navigation" class="portal-app-mobile" x-cloak x-show="open" x-transition.opacity>
        <div class="portal-app-container portal-app-mobile-inner">
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Módulos</a>
            <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit')) aria-current="page" @endif>Mi perfil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Cerrar sesión</button>
            </form>
        </div>
    </div>
</nav>
