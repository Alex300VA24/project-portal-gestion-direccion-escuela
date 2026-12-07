{{--
    Dos cargas distintas, controladas por resources/js/cargas.js:
    - #portal-splash: obligatoria al entrar a un módulo distinto; dura 2,5 segundos.
      Volver al inicio del portal no la muestra.
    - #portal-wait: translúcida, solo si una petición u operación tarda.
--}}
@php
    $areas = collect(config('portal.modules'))->mapWithKeys(fn (array $module) => [
        \Illuminate\Support\Str::before($module['route'], '.') => [
            'name' => $module['name'], 'desc' => $module['desc'], 'icon' => $module['icon'],
        ],
    ]);
    $segment = (string) request()->segment(1);
    // «portal» agrupa el inicio y las pantallas que no pertenecen a ningún módulo.
    $area = $areas->has($segment) ? $segment : 'portal';
    $shown = $areas[$area] ?? $areas->first();
@endphp

<div id="portal-splash" class="portal-splash" data-area="{{ $area }}" role="status" aria-live="polite" hidden>
    <div class="portal-splash-context escena">
        <x-brand class="portal-splash-brand" subtitle="Escuela de Ingeniería Informática · UNT" :href="route('dashboard')" />
        <x-friso />
        <div class="portal-splash-copy">
            <p class="portal-splash-kicker">Ingresando a</p>
            <p class="portal-splash-title" data-splash-name>{{ $shown['name'] }}</p>
            <p class="portal-splash-desc" data-splash-desc>{{ $shown['desc'] }}</p>
        </div>
        <x-escena-edificio />
    </div>
    <div class="portal-splash-panel">
        <div class="portal-loader" aria-hidden="true">
            <span class="portal-loader-halo"></span>
            <svg class="portal-loader-rings" viewBox="0 0 220 220">
                <circle class="portal-loader-track" cx="110" cy="110" r="100"/>
                <circle class="portal-loader-arc" cx="110" cy="110" r="100"/>
                <circle class="portal-loader-arc-2" cx="110" cy="110" r="86"/>
                <circle class="portal-loader-dots" cx="110" cy="110" r="72"/>
            </svg>
            <span class="portal-splash-icon"><x-portal.module-icon :d="$shown['icon']" :size="56" /></span>
        </div>
        <p class="portal-splash-loading">Cargando<span class="portal-dots" aria-hidden="true"><i>.</i><i>.</i><i>.</i></span></p>
        <div class="portal-progress" aria-hidden="true"><i></i></div>
        <x-sello-sede class="login-watermark" />
    </div>
</div>

<x-app.wait />

<script type="application/json" id="portal-areas">@json($areas)</script>
<script>
    // Se decide antes de pintar la página para que el contenido no parpadee bajo la carga.
    (() => {
        const splash = document.getElementById('portal-splash');
        const area = splash.dataset.area;
        const total = 2500;
        try {
            const last = sessionStorage.getItem('portal-area');
            let until = Number(sessionStorage.getItem('portal-splash-until') || 0);
            if (area === 'portal') {
                until = 0;
                sessionStorage.removeItem('portal-splash-until');
            } else if (last && last !== area) {
                until = Date.now() + total;
                sessionStorage.setItem('portal-splash-until', until);
            }
            sessionStorage.setItem('portal-area', area);
            const remaining = Math.min(until - Date.now(), total);
            if (remaining > 0) {
                // La barra continúa desde lo ya transcurrido en la página anterior.
                splash.style.setProperty('--splash-offset', `${remaining - total}ms`);
                splash.hidden = false;
                setTimeout(() => { splash.hidden = true; }, remaining);
            }
        } catch {}
    })();
</script>
