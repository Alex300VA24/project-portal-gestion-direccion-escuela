@php
    $areas = config('portal.areas', []);
    $roleSearch = collect($byRole)->map(fn ($data) => collect($data['modules'])
        ->map(fn ($module) => [
            'code' => $module['code'],
            'area' => $module['area'],
            'searchText' => implode(' ', [$module['name'], $module['desc'], $module['code'], $module['area_name']]),
        ])->all())->all();
    $portalConfig = [
        'active' => $activeRole,
        'search' => (object) $roleSearch,
        'roleUrl' => route('portal.role'),
        'csrf' => csrf_token(),
    ];
@endphp

<x-portal.workspace title="Mis módulos" :role="$byRole[$activeRole]['label'] ?? null"
    :x-data="'portalHome('.\Illuminate\Support\Js::from($portalConfig).')'">
    <x-page-header title="Mis módulos" description="Abre los módulos disponibles para tu rol activo.">
        @if ($roles)
            <x-slot:actions class="portal-home-role-picker">
                @include('portal.partials.role-picker')
            </x-slot:actions>
        @endif
    </x-page-header>

    @include('portal.partials.role-status')

    @foreach ($byRole as $role => $data)
        <x-kpi-strip class="portal-home-kpis" :x-show="'role === '.\Illuminate\Support\Js::from($role)"
            :x-cloak="$role === $activeRole ? null : ''"
            :items="[
                ['label' => 'Módulos habilitados', 'value' => count($data['modules']), 'total' => $total, 'featured' => true],
                ['label' => 'Sin acceso con este rol', 'value' => count($data['locked'])],
                ['label' => 'Áreas con acceso', 'value' => count(array_filter($data['coverage'], fn ($area) => $area['enabled'] > 0)), 'total' => count($areas)],
            ]" />
    @endforeach

    @if ($roles)
        <div class="portal-home-columns">
            <section class="portal-home-catalog" aria-labelledby="portal-modules-title">
                <div class="portal-home-catalog-heading">
                    <h2 id="portal-modules-title">Accesos directos</h2>
                    <label class="portal-home-search">
                        <span class="sr-only">Buscar entre tus módulos</span>
                        <x-portal.module-icon d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" :size="17" />
                        <input type="search" x-model="query" placeholder="Buscar módulo">
                    </label>
                </div>
                <p class="sr-only" role="status" x-text="searchResults"></p>
                @foreach ($byRole as $role => $data)
                    @include('portal.partials.home-catalog', ['roleIndex' => $loop->index])
                @endforeach
            </section>
            <aside aria-label="Acceso por área">
                @foreach ($byRole as $role => $data)
                    @include('portal.partials.home-context', ['roleIndex' => $loop->index])
                @endforeach
            </aside>
        </div>
    @else
        <section class="portal-home-empty institution-panel" aria-label="Módulos disponibles">
            <x-portal.empty-state title="Tu cuenta aún no tiene un rol asignado"
                icon="M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3">
                Pide a la Dirección de Escuela que te asigne un rol para ver tus módulos.
            </x-portal.empty-state>
        </section>
    @endif
</x-portal.workspace>
