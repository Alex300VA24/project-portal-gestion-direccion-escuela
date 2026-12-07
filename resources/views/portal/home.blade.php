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
    $date = fn ($value) => $value->locale('es')->isoFormat('D MMM YYYY');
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

    @foreach ($byRole as $role => $data)
        <div class="portal-dash" x-show="role === @js($role)" @if ($role !== $activeRole) x-cloak @endif>
            <x-kpi-strip class="portal-dash-kpis" :items="array_values(array_filter([
                ['label' => 'Módulos habilitados', 'value' => count($data['modules']), 'total' => $total, 'featured' => true, 'icon' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z'],
                ['label' => 'Avisos sin leer', 'value' => $data['unread'], 'icon' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4'],
                $period ? ['label' => 'Semana académica', 'value' => $period['week'], 'total' => $period['weeks'], 'icon' => 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM8 3v4M16 3v4M3 10h18'] : null,
                $period ? ['label' => 'Días para cerrar el período', 'value' => $period['daysLeft'], 'icon' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 7v5l3 2'] : null,
            ]))" />

            <div class="portal-dash-columns">
                <div class="portal-dash-main">
                    @if ($agenda = $data['agenda'])
                        <section class="portal-overview-panel institution-panel" aria-labelledby="portal-agenda-{{ $role }}">
                            <header>
                                <x-app.icon name="check" :size="21" />
                                <h2 id="portal-agenda-{{ $role }}">{{ $agenda['title'] }}</h2>
                            </header>
                            @if ($agenda['items'] === [])
                                <p class="portal-overview-empty">{{ $agenda['empty'] }}</p>
                            @else
                                <ul class="portal-dash-agenda">
                                    @foreach ($agenda['items'] as $item)
                                        <li>
                                            <a href="{{ $item['url'] }}">
                                                <span class="institution-card-icon"><x-portal.module-icon :d="$item['icon']" :size="20" /></span>
                                                <span>
                                                    <strong>{{ $item['title'] }}</strong>
                                                    <small>{{ $item['detail'] }}</small>
                                                </span>
                                                <span class="portal-dash-count"><b>{{ $item['value'] }}</b>@if ($item['unit'])<small>{{ $item['unit'] }}</small>@endif</span>
                                                <x-app.icon name="arrow" :size="16" />
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endif

                    <section class="portal-overview-panel institution-panel" aria-labelledby="portal-activity-{{ $role }}">
                        <header>
                            <x-app.icon name="bell" :size="21" />
                            <h2 id="portal-activity-{{ $role }}">Novedades de tus módulos</h2>
                        </header>
                        @include('portal.partials.activity', ['notices' => $activity[$role]])
                    </section>
                </div>

                <aside class="portal-dash-aside" aria-label="Resumen académico">
                    @if ($period)
                        <section class="portal-overview-panel institution-panel">
                            <header>
                                <x-app.icon name="book" :size="21" />
                                <h2>Período {{ $period['code'] }}</h2>
                            </header>
                            <div class="portal-dash-body">
                                <x-progress-row label="Avance (%)" :value="$period['percent']" :total="100"
                                    :accessible-label="'Avance del período: '.$period['percent'].' por ciento'" />
                                <dl class="portal-dash-facts">
                                    <div><dt>Inicio</dt><dd>{{ $date($period['start']) }}</dd></div>
                                    <div><dt>Cierre</dt><dd>{{ $date($period['end']) }}</dd></div>
                                    @if ($period['next'])
                                        <div><dt>Siguiente: {{ $period['next']['code'] }}</dt><dd>{{ $date($period['next']['start']) }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                        </section>
                    @endif

                    @if ($data['figures'])
                        <section class="portal-overview-panel institution-panel">
                            <header>
                                <x-app.icon name="profile" :size="21" />
                                <h2>La Escuela en cifras</h2>
                            </header>
                            <dl class="portal-dash-figures">
                                @foreach ($data['figures'] as $figure)
                                    <div><dt>{{ $figure['label'] }}</dt><dd>{{ $figure['value'] }}</dd></div>
                                @endforeach
                            </dl>
                        </section>
                    @endif

                    <section class="portal-overview-panel institution-panel">
                        <header>
                            <x-app.icon name="check" :size="21" />
                            <h2>Acceso por área</h2>
                        </header>
                        <div class="portal-dash-body portal-home-coverage">
                            @foreach ($data['coverage'] as $area)
                                <x-progress-row :label="$area['name']" :value="$area['enabled']" :total="$area['total']"
                                    segmented :segments="$area['segments']" />
                            @endforeach
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    @endforeach

    @if ($roles === [])
        <p class="portal-overview-empty institution-panel">Tu cuenta aún no tiene un rol asignado. Cuando te asignen uno, verás aquí tus módulos y novedades.</p>
    @endif
</x-portal.workspace>
