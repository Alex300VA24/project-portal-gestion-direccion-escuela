@php
    $user = auth()->user();
    $firstName = \Illuminate\Support\Str::of($user->name)->trim()->before(' ');
    $label = $activeRole ? config("portal.roles.{$activeRole}.label") : null;
    $portalConfig = [
        'active' => $activeRole,
        'search' => (object) array_fill_keys($roles, []),
        'roleUrl' => route('portal.role'),
        'csrf' => csrf_token(),
    ];
@endphp

<x-portal.workspace title="Inicio" :role="$label"
    :x-data="'portalHome('.\Illuminate\Support\Js::from($portalConfig).')'">
    <x-page-header class="portal-welcome" :x-data="(string) \Illuminate\Support\Js::from(['firstName' => $firstName->toString(), 'email' => $user->email])"
        @portal-profile-updated.window="firstName = $event.detail.name.trim().split(/\s+/)[0]; email = $event.detail.email">
        <x-slot:heading>Hola, <span class="portal-greeting-name" x-text="firstName">{{ $firstName }}</span></x-slot:heading>
        <p x-text="email">{{ $user->email }}</p>
        <x-slot:beforeTitle><x-banner-escuela class="portal-welcome-art" curva /></x-slot:beforeTitle>
        @if ($roles)
            <x-slot:actions class="portal-home-role-picker">
                @include('portal.partials.role-picker')
            </x-slot:actions>
        @endif
    </x-page-header>

    @include('portal.partials.role-status')

    <div class="portal-overview">
        <section class="portal-overview-panel institution-panel" aria-labelledby="portal-activity-title">
            <header>
                <x-app.icon name="bell" :size="21" />
                <h2 id="portal-activity-title">Novedades de tus módulos</h2>
            </header>
            @forelse ($activity as $role => $notices)
                <div x-show="role === @js($role)" @if ($role !== $activeRole) x-cloak @endif>
                    @include('portal.partials.activity')
                </div>
            @empty
                <p class="portal-overview-empty">Cuando te asignen un rol, podrás ver aquí sus novedades.</p>
            @endforelse
        </section>

        <section class="portal-overview-panel institution-panel" aria-labelledby="portal-purpose-title">
            <header>
                <x-app.icon name="book" :size="21" />
                <h2 id="portal-purpose-title">¿Para qué sirve cada módulo?</h2>
            </header>
            <ul class="portal-overview-list portal-module-directory">
                @foreach (config('portal.modules') as $module)
                    <li class="portal-overview-entry">
                        <span class="institution-card-icon"><x-portal.module-icon :d="$module['icon']" :size="20" /></span>
                        <div>
                            <h3>{{ $module['name'] }}</h3>
                            <p>{{ $module['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-portal.workspace>
