@props(['breadcrumbs' => [], 'role' => null, 'readingControls' => false])

@php
    $user = auth()->user();
    $initials = $user ? collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') : '';
    $photo = $user?->profile_photo_url ?? config('portal.images.usuario_por_defecto');
@endphp
<header class="institution-topbar" x-data="{ dark: document.documentElement.dataset.theme === 'dark', accountRole: @js($role), accountName: @js($user?->name), initials: @js($initials) }"
    @portal-theme-changed.window="dark = $event.detail.dark"
    @portal-profile-updated.window="
        accountName = $event.detail.name;
        initials = accountName.trim().split(/\s+/).slice(0, 2).map(part => Array.from(part)[0]).join('').toLocaleUpperCase('es');
    "
    @storage.window="
        if ($event.key === 'portal-theme') {
            dark = $event.newValue === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            $dispatch('portal-theme-changed', { dark });
        }
    "
    @portal-role-changed.window="accountRole = $event.detail.label">
    <nav aria-label="Ruta actual" class="institution-breadcrumb">
        <ol>
            @forelse ($breadcrumbs as $crumb)
                <li>
                    @if ($loop->last)
                        <span aria-current="page">{{ $crumb['label'] }}</span>
                    @elseif (!empty($crumb['href']))
                        <a href="{{ $crumb['href'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span>{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @empty
                <li><span aria-current="page">Portal</span></li>
            @endforelse
        </ol>
    </nav>
    <div class="institution-actions institution-account">
        {{ $slot }}
        @if ($readingControls)
            <x-btn variant="icon" aria-label="Accesibilidad" title="Accesibilidad" aria-haspopup="dialog"
                aria-controls="institution-reading-dialog" x-on:click="$dispatch('portal-open-reading-preferences')">
                <x-app.icon name="accessibility" :size="20" />
            </x-btn>
        @endif
        <x-btn variant="icon" aria-label="Tema oscuro" ::aria-pressed="dark.toString()"
            x-on:click="
                dark = !dark;
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
                try { localStorage.setItem('portal-theme', document.documentElement.dataset.theme); } catch {}
                $dispatch('portal-theme-changed', { dark });
            ">
            <x-portal.module-icon d="M12 3a9 9 0 1 0 9 9 7 7 0 0 1-9-9Z" :size="19" />
        </x-btn>
        @if ($user)
            <details class="institution-account-menu" x-on:click.outside="$el.open = false"
                x-on:keydown.escape.stop="if ($el.open) { $el.open = false; $refs.trigger.focus(); }">
                <summary x-ref="trigger">
                    <span class="institution-avatar" aria-hidden="true">
                        @if ($photo)<img src="{{ $photo }}" alt="">@else<span x-text="initials">{{ $initials }}</span>@endif
                    </span>
                    <span class="institution-account-name">
                        <strong x-text="accountName">{{ $user->name }}</strong>
                        @if ($role)<small x-text="accountRole">{{ $role }}</small>@endif
                    </span>
                    <x-portal.module-icon d="m6 9 6 6 6-6" :size="16" />
                </summary>
                <div class="institution-account-links">
                    <button type="button" aria-haspopup="dialog" aria-controls="institution-profile-dialog"
                        @click="$el.closest('details').open = false; $refs.trigger.focus(); $dispatch('portal-open-profile')">
                        <x-app.icon name="profile" /> Mi perfil
                    </button>
                    @isset($accountLinks){{ $accountLinks }}@endisset
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="institution-logout"><x-app.icon name="logout" /> Cerrar sesión</button>
                    </form>
                </div>
            </details>
        @endif
    </div>
</header>
