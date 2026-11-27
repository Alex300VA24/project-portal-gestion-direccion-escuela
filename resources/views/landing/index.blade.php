@extends('layouts.site')

@section('title', config('portal.name').' · '.config('portal.institution'))
@section('site-body-class', 'institution-page')
@section('body-class', 'public-portal')
@section('site-pattern')@endsection

@php
    $modules = config('portal.modules');
    $areas = config('portal.areas');
    $contact = config('portal.contact');
    $profiles = config('portal.profiles');
    $enter = auth()->check() ? route('dashboard') : route('login');
    $enterLabel = auth()->check() ? 'Ir al portal' : 'Iniciar sesión';
    $modulesByArea = collect($modules)->groupBy('area', preserveKeys: true);
    $nodeCount = count($modules);
    $arrow = 'M5 12h14M13 6l6 6-6 6';
    $check = 'm5 12 4 4L19 6';
    $steps = [
        ['Inicia sesión', 'Usa tu correo institucional.'],
        ['Consulta tu rol', 'El portal identifica tus perfiles y tu módulo principal.'],
        ['Abre un módulo', 'Elige entre los sistemas habilitados para tu rol.'],
    ];
    $demoOn = config('portal.roles.alumno.modules');
@endphp

@section('body')
<div x-data="landing" @hashchange.window="section = window.location.hash || '#inicio'">
    <a class="skip-link" href="#inicio">Saltar al contenido</a>

    <div class="public-institution institution-on-navy">
        <div class="public-wrap">
            <span>{{ config('portal.institution') }}<span class="public-affiliation"> · Facultad de Ingeniería · Escuela de Ingeniería Informática</span></span>
            <nav aria-label="Ayuda y accesibilidad">
                <a href="#contacto">Ayuda</a>
                <a href="#accesibilidad">Accesibilidad</a>
            </nav>
        </div>
        <x-friso />
    </div>

    <header class="public-header">
        <div class="public-wrap">
            <x-brand subtitle="Escuela de Ingeniería Informática" href="#inicio" />
            <nav aria-label="Principal">
                <a href="#inicio" aria-current="location" :aria-current="section === '#inicio' ? 'location' : null">Inicio</a>
                <a href="#modulos" :aria-current="section === '#modulos' ? 'location' : null">Módulos</a>
                <a href="#acceso" :aria-current="section === '#acceso' ? 'location' : null">Acceso por rol</a>
                <a href="#contacto" :aria-current="section === '#contacto' ? 'location' : null">Contacto</a>
            </nav>
            <x-btn :href="$enter">{{ $enterLabel }} <x-portal.module-icon :d="$arrow" :size="17" /></x-btn>
        </div>
    </header>

    <main id="inicio" tabindex="-1">
        <section class="public-hero" aria-labelledby="hero-title">
            <div class="public-wrap public-hero-layout">
                <div>
                    <h1 id="hero-title">Los sistemas de la escuela, en <em>un solo portal</em>.</h1>
                    <p>Un solo acceso para coordinar procesos académicos, calidad, seguimiento y servicios de la Dirección de Escuela de Ingeniería Informática.</p>
                    <div class="institution-actions">
                        <x-btn :href="$enter">{{ $enterLabel }} <x-portal.module-icon :d="$arrow" :size="18" /></x-btn>
                        <x-btn href="#modulos" variant="secondary">Ver los módulos</x-btn>
                    </div>
                    <x-kpi-strip :items="[
                        ['label' => 'Módulos', 'value' => $nodeCount, 'featured' => true],
                        ['label' => 'Áreas de gestión', 'value' => count($areas)],
                        ['label' => 'Acceso', 'value' => 'Por rol'],
                    ]" />
                </div>
                <div class="public-seal">
                    <x-sello />
                    @foreach ($modules as $code => $module)
                        @php
                            $angle = 2 * M_PI * $loop->index / $nodeCount - M_PI / 2;
                            $x = 50 + 32 * cos($angle);
                            $y = 50 + 32 * sin($angle);
                        @endphp
                        <a class="public-seal-node" href="#modulo-{{ strtolower($code) }}" aria-label="{{ $module['name'] }}"
                            style="--node-x:{{ number_format($x, 3, '.', '') }}%;--node-y:{{ number_format($y, 3, '.', '') }}%"
                            @click="openModule($event, 'modulo-{{ strtolower($code) }}')">
                            <x-portal.module-icon :d="$module['icon']" :size="19" />
                            <span>{{ $code }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="modulos" class="public-wrap public-section" aria-labelledby="modules-title">
            <div class="public-section-heading">
                <h2 id="modules-title">Módulos de gestión</h2>
                <div role="group" aria-label="Filtrar por área" class="public-filters">
                    <button type="button" aria-pressed="true" :aria-pressed="area === 'todas'" @click="area = 'todas'">Todas</button>
                    @foreach ($areas as $key => $item)
                        <button type="button" aria-pressed="false" :aria-pressed="area === @js($key)" @click="area = @js($key)">
                            {{ $item['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>
            @foreach ($areas as $key => $item)
                <div class="public-area" x-show="area === 'todas' || area === @js($key)">
                    <h3><x-portal.module-icon :d="$item['icon']" /> {{ $item['name'] }}</h3>
                    <div class="public-module-grid">
                        @foreach ($modulesByArea->get($key, []) as $code => $module)
                            <x-module-card :id="'modulo-'.strtolower($code)" tabindex="-1" :code="$code" :title="$module['name']"
                                :description="$module['desc']" :icon="$module['icon']" :href="$enter" :nested="true" />
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <section id="acceso" class="public-wrap public-section" aria-labelledby="access-title">
            <div class="public-section-heading"><h2 id="access-title">Acceso por rol</h2></div>
            <div class="public-walkthrough">
                <ol aria-label="Recorrido en tres pasos">
                    @foreach ($steps as $i => [$title, $detail])
                        <li>
                            <button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" :aria-pressed="step === {{ $i }}" @click="pick({{ $i }})">
                                <b aria-hidden="true">{{ $loop->iteration }}</b>
                                <span><strong>{{ $title }}</strong><small>{{ $detail }}</small></span>
                            </button>
                        </li>
                    @endforeach
                </ol>
                <div class="public-demo institution-panel" aria-live="polite">
                    <div x-show="step === 0"><strong>Iniciar sesión</strong><p>lucia@unitru.edu.pe</p></div>
                    <div x-cloak x-show="step === 1"><strong>Hola, Lucía</strong><p>Roles reconocidos: Estudiante y Docente.</p></div>
                    <div x-cloak x-show="step === 2">
                        <strong>Módulos de estudiante</strong>
                        <ul>@foreach ($demoOn as $code)<li>{{ $modules[$code]['name'] }}</li>@endforeach</ul>
                    </div>
                </div>
            </div>
            <div id="portal" class="public-profiles">
                <h3>Explora los perfiles</h3>
                @if ($photo = config('portal.images.escuela'))
                    <img class="public-school-photo" src="{{ asset($photo) }}" alt="Escuela de Ingeniería Informática" loading="lazy" width="560" height="260">
                @endif
                <div class="public-filters" role="tablist" aria-label="Perfiles"
                    @keydown.arrow-right.prevent="moveTab($event, 1)" @keydown.arrow-left.prevent="moveTab($event, -1)"
                    @keydown.home.prevent="moveTab($event, 'first')" @keydown.end.prevent="moveTab($event, 'last')">
                    @foreach ($profiles as $i => $profile)
                        <button type="button" role="tab" id="tab-{{ $i }}" aria-controls="panel-{{ $i }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}" :aria-selected="tab === {{ $i }}"
                            tabindex="{{ $loop->first ? '0' : '-1' }}" :tabindex="tab === {{ $i }} ? 0 : -1"
                            @click="tab = {{ $i }}">{{ $profile['label'] }}</button>
                    @endforeach
                </div>
                @foreach ($profiles as $i => $profile)
                    <div class="public-profile-panel" role="tabpanel" tabindex="0" id="panel-{{ $i }}" aria-labelledby="tab-{{ $i }}"
                        @unless($loop->first) x-cloak @endunless x-show="tab === {{ $i }}">
                        <p>{{ $profile['desc'] }}</p>
                        <ul>
                            @foreach ($profile['modules'] as $code)<li>{{ $modules[$code]['name'] }}</li>@endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <div class="public-matrix institution-panel" role="region" aria-label="Matriz de acceso por rol" tabindex="0">
                <table>
                    <caption>Asignación referencial. El acceso efectivo depende de los permisos de tu cuenta.</caption>
                    <thead>
                        <tr>
                            <th scope="col">Módulo</th>
                            @foreach ($profiles as $profile)<th scope="col">{{ $profile['label'] }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $code => $module)
                            <tr>
                                <th scope="row">{{ $module['name'] }}</th>
                                @foreach ($profiles as $profile)
                                    <td>
                                        @if (in_array($code, $profile['modules'], true))
                                            <x-portal.module-icon :d="$check" :size="18" /><span class="sr-only">Incluido</span>
                                        @else
                                            <span aria-hidden="true">–</span><span class="sr-only">Sin acceso</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="public-cta institution-on-navy" aria-labelledby="cta-title">
            <x-friso />
            <div class="public-wrap">
                <div><h2 id="cta-title">Ingresa con tu cuenta institucional</h2><p>Consulta los módulos habilitados para tu rol.</p></div>
                <x-btn variant="light" :href="$enter">{{ $enterLabel }} <x-portal.module-icon :d="$arrow" :size="17" /></x-btn>
            </div>
        </section>
    </main>

    <footer id="contacto" class="public-footer">
        <div class="public-wrap public-footer-columns">
            <div><x-brand :show-mark="false" href="#inicio" /><p>Dirección de Escuela de Ingeniería Informática</p></div>
            <div>
                <h2>Portal</h2>
                <ul><li><a href="#modulos">Módulos</a></li><li><a href="#acceso">Acceso por rol</a></li><li><a href="{{ $enter }}">{{ $enterLabel }}</a></li></ul>
            </div>
            <div>
                <h2 id="accesibilidad">Accesibilidad</h2>
                <p>Si necesitas ayuda para usar el portal, contacta a soporte.</p>
                <p>{{ $contact['support'] }}</p>
            </div>
            <div>
                <h2>Contacto</h2>
                <ul><li>{{ $contact['email'] }}</li><li>{{ $contact['phone'] }}</li><li>{{ $contact['location'] }}</li></ul>
            </div>
        </div>
        <div class="public-wrap public-legal">© {{ now()->year }} {{ config('portal.institution') }}</div>
    </footer>
</div>
@endsection
