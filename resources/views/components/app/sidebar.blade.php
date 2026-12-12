@props(['module' => null, 'navigation' => [], 'footerLinks' => [], 'home' => null, 'collapsible' => false, 'subtitle' => null])

<aside @class(['institution-sidebar', 'institution-sidebar--collapsible' => $collapsible])
    @if ($collapsible)
        x-data="{ expanded: false }"
        :class="{ 'is-collapsed': !expanded }"
        @keydown.escape="if (expanded && $refs.menuToggle.getClientRects().length) { expanded = false; $refs.menuToggle.focus(); }"
        @click.outside="if (!$event.target.closest('dialog')) expanded = false"
    @endif>
    <x-brand :title="$module ?? 'Portal de Gestión'"
        :subtitle="$subtitle ?? ($module ? config('portal.name') : 'Dirección de Escuela')"
        :href="$home ?? route('dashboard')" />
    @if ($collapsible)
        <button type="button" class="institution-sidebar-toggle" x-cloak x-ref="menuToggle"
            aria-controls="institution-module-nav institution-module-footer" :aria-expanded="expanded.toString()"
            @click="expanded = !expanded">
            <x-portal.module-icon d="M4 6h16M4 12h16M4 18h16" :size="19" /> Menú
        </button>
    @endif
    <x-friso />
    <nav @if ($collapsible) id="institution-module-nav" @endif class="institution-sidebar-nav"
        aria-label="{{ $module ? 'Secciones de '.$module : 'Secciones del portal' }}">
        @foreach ($navigation as $group)
            @if ($group['items'] !== [])
                <div class="institution-nav-group">
                    @if (!empty($group['label']))<p>{{ $group['label'] }}</p>@endif
                    @foreach ($group['items'] as $item)
                        @php
                            $routeName = $item['route'] ?? null;
                            $patterns = (array) ($item['active'] ?? $routeName);
                            $active = $item['current'] ?? ($patterns !== [] && request()->routeIs(...$patterns));
                            $url = $item['href'] ?? ($routeName ? route($routeName, $item['params'] ?? []) : null);
                            $accessibleLabel = $item['accessibleLabel'] ?? $item['label'];
                            // Un ítem con children no navega: es un
                            // desplegable de subopciones (p. ej. Mis
                            // sílabos del profesor).
                            $children = $item['children'] ?? [];
                            $childActive = $children !== [] && collect($children)->contains(function ($child): bool {
                                $childPatterns = (array) ($child['active'] ?? $child['route'] ?? null);

                                return $childPatterns !== [] && request()->routeIs(...$childPatterns);
                            });
                        @endphp
                        @if ($children !== [])
                            <details @if ($active || $childActive) open @endif>
                                <summary @if ($childActive) class="is-active" @endif>
                                    @if (isset($item['iconName']))<x-app.icon :name="$item['iconName']" />@endif
                                    @if (!empty($item['icon']))<x-portal.module-icon :d="$item['icon']" :size="19" />@endif
                                    <span class="institution-nav-label">{{ $item['label'] }}</span>
                                    <x-portal.module-icon class="institution-nav-chevron" d="m6 9 6 6 6-6" :size="16" />
                                </summary>
                                <div class="institution-nav-children">
                                    @foreach ($children as $child)
                                        @php
                                            $childUrl = $child['href'] ?? (($child['route'] ?? null) ? route($child['route'], $child['params'] ?? []) : null);
                                            $childPatterns = (array) ($child['active'] ?? $child['route'] ?? null);
                                            $childCurrent = $childPatterns !== [] && request()->routeIs(...$childPatterns);
                                        @endphp
                                        @if ($childUrl)
                                            <a href="{{ $childUrl }}" @if ($childCurrent) aria-current="page" @endif>
                                                @if (!empty($child['icon']))<x-portal.module-icon :d="$child['icon']" :size="19" />@endif
                                                <span class="institution-nav-label">{{ $child['label'] }}</span>
                                                @if (!empty($child['badge']))<span class="institution-nav-badge">{{ $child['badge'] }}</span>@endif
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </details>
                        @elseif ($url)
                            <a href="{{ $url }}" @if ($active) aria-current="page" @endif
                                @if (isset($item['accessibleLabel'])) aria-label="{{ $accessibleLabel }}" @endif>
                                @if (isset($item['iconName']))<x-app.icon :name="$item['iconName']" />@endif
                                @if (!empty($item['icon']))<x-portal.module-icon :d="$item['icon']" :size="19" />@endif
                                <span class="institution-nav-label">{{ $item['label'] }}</span>
                                @if (!empty($item['badge']))<span class="institution-nav-badge" @if (isset($item['accessibleLabel'])) aria-hidden="true" @endif>{{ $item['badge'] }}</span>@endif
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        @endforeach
        {{ $slot }}
    </nav>
    <div @if ($collapsible) id="institution-module-footer" @endif class="institution-sidebar-footer">
        @if ($module)
            <button type="button" aria-haspopup="dialog" aria-controls="institution-help-dialog"
                x-on:click="$dispatch('portal-open-help-dialog')">
                <x-app.icon name="help" />
                <span class="institution-nav-label">Ayuda</span>
            </button>
            <a href="{{ route(auth()->check() ? 'dashboard' : 'landing') }}">
                <x-portal.module-icon d="m9 6-6 6 6 6M3 12h12a4 4 0 0 1 4 4v3" :size="19" />
                <span class="institution-nav-label">Volver al portal</span>
            </a>
        @endif
        @foreach ($footerLinks as $link)
            <a href="{{ $link['href'] }}">
                @if (!empty($link['icon']))<x-portal.module-icon :d="$link['icon']" :size="19" />@endif
                <span class="institution-nav-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
        @if ($module)
            @auth
                <button type="button" aria-haspopup="dialog" aria-controls="institution-module-dialog"
                    x-on:click="$dispatch('portal-open-module-dialog')">
                    <x-app.icon name="modules" />
                    <span class="institution-nav-label">Cambiar de módulo</span>
                </button>
            @endauth
        @elseif (auth()->check())
            <a href="{{ route('portal.help') }}" @if (request()->routeIs('portal.help')) aria-current="page" @endif>
                <x-app.icon name="help" />
                <span class="institution-nav-label">Ayuda</span>
            </a>
        @endif
    </div>
</aside>
