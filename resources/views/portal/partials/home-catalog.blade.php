<div x-show="role === @js($role)" @if ($role !== $activeRole) x-cloak @endif class="portal-home-role-catalog">
    @if ($data['modules'] === [])
        <div class="portal-home-empty institution-panel" x-show="!query.trim()">
            <x-portal.empty-state title="Este rol no tiene módulos habilitados">Si necesitas acceso, consulta con la Dirección de Escuela.</x-portal.empty-state>
        </div>
    @endif

    @foreach ($areas as $area => $definition)
        @php
            $modules = array_filter($data['modules'], fn ($module) => $module['area'] === $area);
            $areaTotal = $data['coverage'][$loop->index]['total'];
        @endphp
        @continue($modules === [])
        <section class="portal-home-area" x-show="filtered.some(module => module.area === @js($area))">
            <h3>{{ $definition['name'] }} <small>{{ count($modules) }} de {{ $areaTotal }}</small></h3>
            <div class="portal-home-area-grid">
                @foreach ($modules as $module)
                    <x-module-card nested :code="$module['code']" :title="$module['name']" :description="$module['desc']"
                        :icon="$module['icon']" :href="$module['url']"
                        :x-show="'filtered.some(module => module.code === '.\Illuminate\Support\Js::from($module['code']).')'">
                        <x-slot:linkIcon><x-app.icon name="arrow" :size="16" /></x-slot:linkIcon>
                    </x-module-card>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="portal-home-empty institution-panel" x-cloak x-show="query.trim() && !filtered.length">
        <x-portal.empty-state title="Ningún módulo coincide">Prueba con otro nombre, código o área.</x-portal.empty-state>
    </div>

    <details class="portal-home-locked institution-panel" x-effect="if (role !== @js($role)) $el.open = false">
        <summary>
            <span><x-app.icon name="lock" :size="17" /> Sin acceso con este rol <b>{{ count($data['locked']) }}</b></span>
            <x-app.icon name="chevron" :size="18" />
        </summary>
        @if ($data['locked'] === [])
            <p>Tu rol tiene acceso a los {{ $total }} módulos.</p>
        @endif
        @foreach ($areas as $area => $definition)
            @php($locked = array_filter($data['locked'], fn ($module) => $module['area'] === $area))
            @continue($locked === [])
            @php($id = 'portal-locked-'.$roleIndex.'-'.$loop->index)
            <div class="portal-home-locked-area">
                <button type="button" aria-expanded="false" :aria-expanded="(openArea === @js($id)).toString()"
                    aria-controls="{{ $id }}" @click="openArea = openArea === @js($id) ? null : @js($id)">
                    <span>{{ $definition['name'] }} · {{ count($locked) }}</span>
                    <x-app.icon name="chevron" :size="16" />
                </button>
                <ul id="{{ $id }}" x-cloak x-show="openArea === @js($id)">
                    @foreach ($locked as $module)
                        <li>
                            <strong>{{ $module['name'] }}</strong>
                            <small>{{ $module['available_for'] ? 'Disponible para '.implode(', ', $module['available_for']) : 'Sin roles con acceso asignado' }}</small>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </details>
</div>
