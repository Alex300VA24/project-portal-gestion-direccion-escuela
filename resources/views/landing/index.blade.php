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
    $photo = config('portal.images.escuela');
    $entrance = config('portal.images.entrada');
    $featured = ['CAL', 'PMA', 'SES', 'INV'];
    $icons = [
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
        'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M18 14.5a7 7 0 0 1 4 6.5',
        'help' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7M12 17h.01',
        'access' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7h.01M7 10l5 1 5-1M12 11v3l-2.5 4M12 14l2.5 4',
        'enter' => 'M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5M10 8l4 4-4 4M14 12H3',
        'grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'layers' => 'M12 3l9 4.5-9 4.5-9-4.5zM3 12l9 4.5 9-4.5M3 16.5l9 4.5 9-4.5',
        'lock' => 'M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3',
        'bank' => 'M3 21h18M4 18h16M6 18v-8M10 18v-8M14 18v-8M18 18v-8M3 10h18L12 3z',
        'cap' => 'M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 2 9 2 12 0v-5M22 9v6',
        'doc' => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6',
        'mail' => 'M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM3 7l9 6 9-6',
        'phone' => 'M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2z',
        'pin' => 'M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
    ];
    // Mismo orden que config('portal.profiles').
    $profileIcons = [$icons['bank'], $icons['user'], $icons['cap'], $icons['users'], $icons['doc']];
@endphp

@section('body')
<div x-data="landing" @hashchange.window="section = window.location.hash || '#inicio'">
    <a class="skip-link" href="#inicio">Saltar al contenido</a>

    <div class="public-institution institution-on-navy">
        <div class="public-wrap">
            <span>{{ config('portal.institution') }}<span class="public-affiliation"> · Facultad de Ingeniería · Escuela de Ingeniería Informática</span></span>
            <nav aria-label="Ayuda y accesibilidad">
                <a href="#contacto"><x-portal.module-icon :d="$icons['help']" :size="16" /> Ayuda</a>
                <a href="#accesibilidad"><x-portal.module-icon :d="$icons['access']" :size="16" /> Accesibilidad</a>
            </nav>
        </div>
    </div>

    <header class="public-header">
        <svg class="public-corner" viewBox="0 0 130 130" aria-hidden="true" focusable="false">
            <path class="public-corner-fill" d="M0 0H100C52 28 20 62 0 112Z"/>
            <path class="public-corner-line" d="M112 0C58 30 22 68 0 126"/>
        </svg>
        <div class="public-wrap">
            <x-brand subtitle="Escuela de Ingeniería Informática · UNT" href="#inicio" />
            <nav aria-label="Principal">
                <a href="#inicio" aria-current="location" :aria-current="section === '#inicio' ? 'location' : null">Inicio</a>
                <a href="#modulos" :aria-current="section === '#modulos' ? 'location' : null">Módulos</a>
                <a href="#acceso" :aria-current="section === '#acceso' ? 'location' : null">Acceso por rol</a>
                <a href="#contacto" :aria-current="section === '#contacto' ? 'location' : null">Contacto</a>
            </nav>
            <x-btn :href="$enter"><x-portal.module-icon :d="$icons['user']" :size="18" /> {{ $enterLabel }}</x-btn>
        </div>
    </header>

    <main id="inicio" tabindex="-1">
        <section class="public-hero" aria-labelledby="hero-title">
            <div class="public-wrap public-hero-layout">
                <div class="public-hero-copy">
                    <p class="public-kicker">Sistema institucional</p>
                    <h1 id="hero-title">Portal de Gestión <span>de <em>Dirección</em> de Escuela</span></h1>
                    <p>Un solo portal para la gestión administrativa, académica y de calidad: los principales procesos de la Escuela de Ingeniería Informática en un mismo lugar.</p>
                    <div class="institution-actions">
                        <x-btn :href="$enter"><x-portal.module-icon :d="$icons['enter']" :size="18" /> {{ auth()->check() ? $enterLabel : 'Acceder al sistema' }}</x-btn>
                        <x-btn href="#modulos" variant="secondary"><x-portal.module-icon :d="$icons['grid']" :size="18" /> Ver módulos</x-btn>
                    </div>
                </div>
                <div class="public-hero-visual">
                    @if ($photo)
                        <figure class="public-hero-photo">
                            <img src="{{ asset($photo) }}" alt="Escuela de Ingeniería Informática" width="900" height="500">
                        </figure>
                    @else
                        <x-sello />
                    @endif
                </div>
            </div>
        </section>

        <div class="public-stats">
            <x-kpi-strip class="public-wrap" :items="[
                ['label' => 'Módulos de gestión', 'value' => $nodeCount, 'icon' => $icons['users']],
                ['label' => 'Áreas de gestión', 'value' => count($areas), 'icon' => $icons['layers']],
                ['label' => 'Perfiles de acceso', 'value' => count($profiles), 'icon' => $icons['user']],
                ['label' => 'Acceso', 'value' => 'Por rol', 'icon' => $icons['lock']],
            ]" />
        </div>

        <section class="public-wrap public-featured" aria-labelledby="featured-title">
            <div class="public-title-row">
                <h2 id="featured-title" class="public-title">Módulos destacados</h2>
                <a href="#modulos">Ver todos los módulos <x-portal.module-icon :d="$arrow" :size="16" /></a>
            </div>
            <ul>
                @foreach ($featured as $code)
                    <li>
                        <span class="public-featured-icon"><x-portal.module-icon :d="$modules[$code]['icon']" :size="26" /></span>
                        <div><h3>{{ $modules[$code]['name'] }}</h3><p>{{ $modules[$code]['desc'] }}</p></div>
                        <a href="{{ $enter }}" aria-label="Entrar a {{ $modules[$code]['name'] }}"><x-portal.module-icon :d="$arrow" :size="17" /></a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section id="modulos" class="public-wrap public-section" aria-labelledby="modules-title">
            <div class="public-title-row">
                <h2 id="modules-title" class="public-title">Módulos de gestión</h2>
                <div role="group" aria-label="Filtrar por área" class="public-filters">
                    <button type="button" aria-pressed="true" :aria-pressed="area === 'todas'" @click="area = 'todas'">Todas</button>
                    @foreach ($areas as $key => $item)
                        <button type="button" aria-pressed="false" :aria-pressed="area === @js($key)" @click="area = @js($key)">
                            {{ $item['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="public-areas">
                @foreach ($areas as $key => $item)
                    <div class="public-area" x-show="area === 'todas' || area === @js($key)">
                        <h3><x-portal.module-icon :d="$item['icon']" :size="26" /> {{ $item['name'] }}</h3>
                        <div class="public-module-grid">
                            @foreach ($modulesByArea->get($key, []) as $code => $module)
                                <x-module-card :id="'modulo-'.strtolower($code)" tabindex="-1" :code="$code" :title="$module['name']"
                                    :description="$module['desc']" :icon="$module['icon']" :href="$enter" :nested="true">
                                    <x-slot:linkIcon><x-portal.module-icon :d="$arrow" :size="18" /></x-slot:linkIcon>
                                </x-module-card>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <details class="public-more">
                <summary>Mapa de módulos</summary>
                @include('landing.partials.seal')
            </details>
        </section>

        <section id="acceso" class="public-access" aria-labelledby="access-title">
            <div class="public-wrap">
                <div id="portal" class="public-profiles">
                    <div class="public-access-intro">
                        <span aria-hidden="true"><x-portal.module-icon :d="$icons['users']" :size="34" /></span>
                        <div>
                            <h2 id="access-title">Acceso por rol</h2>
                            <p>Ingresa con tu cuenta institucional y accede a los módulos habilitados según tu rol.</p>
                        </div>
                    </div>
                    <div class="public-roles" role="tablist" aria-label="Perfiles"
                        @keydown.arrow-right.prevent="moveTab($event, 1)" @keydown.arrow-left.prevent="moveTab($event, -1)"
                        @keydown.home.prevent="moveTab($event, 'first')" @keydown.end.prevent="moveTab($event, 'last')">
                        @foreach ($profiles as $i => $profile)
                            <button type="button" role="tab" id="tab-{{ $i }}" aria-controls="panel-{{ $i }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" :aria-selected="tab === {{ $i }}"
                                tabindex="{{ $loop->first ? '0' : '-1' }}" :tabindex="tab === {{ $i }} ? 0 : -1"
                                @click="tab = {{ $i }}"><x-portal.module-icon :d="$profileIcons[$i] ?? $icons['user']" :size="26" /> {{ $profile['label'] }}</button>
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
                <details class="public-more">
                    <summary>Cómo se accede y matriz por módulo</summary>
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
                </details>
            </div>
        </section>

        <section class="public-cta" aria-labelledby="cta-title">
            <div class="public-wrap">
                <div class="public-cta-card institution-on-navy">
                    @if ($entrance)
                        <img class="public-cta-photo" src="{{ asset($entrance) }}" alt="" loading="lazy" width="1104" height="605">
                    @endif
                    <span class="public-cta-mark" aria-hidden="true"><x-portal.module-icon :d="$icons['bank']" :size="54" /></span>
                    <div><h2 id="cta-title">Gestión integrada y de calidad</h2><p>Ingresa con tu cuenta institucional y consulta los módulos habilitados para tu rol.</p></div>
                    <x-btn variant="light" :href="$enter"><x-portal.module-icon :d="$icons['enter']" :size="18" /> {{ $enterLabel }}</x-btn>
                </div>
            </div>
        </section>
    </main>

    <footer id="contacto" class="public-footer">
        <x-friso />
        <div class="public-wrap public-footer-columns">
            <div class="public-footer-brand"><x-brand subtitle="Escuela de Ingeniería Informática · UNT" href="#inicio" /></div>
            <div>
                <h2>Enlaces</h2>
                <ul>
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#modulos">Módulos</a></li>
                    <li><a href="#acceso">Acceso por rol</a></li>
                    <li><a href="{{ $enter }}">{{ $enterLabel }}</a></li>
                </ul>
            </div>
            <div>
                <h2>Servicios</h2>
                <ul>@foreach ($areas as $item)<li><a href="#modulos">{{ $item['name'] }}</a></li>@endforeach</ul>
            </div>
            <div>
                <h2>Contacto</h2>
                <ul class="public-contact">
                    <li><x-portal.module-icon :d="$icons['mail']" :size="18" /> {{ $contact['email'] }}</li>
                    <li><x-portal.module-icon :d="$icons['phone']" :size="18" /> {{ $contact['phone'] }}</li>
                    <li><x-portal.module-icon :d="$icons['pin']" :size="18" /> {{ $contact['location'] }}</li>
                </ul>
            </div>
        </div>
        <div class="public-wrap public-legal">
            <p>© {{ now()->year }} {{ config('portal.institution') }}. Todos los derechos reservados.</p>
            <p id="accesibilidad">Accesibilidad: si necesitas ayuda para usar el portal, contacta a soporte {{ $contact['support'] }}</p>
        </div>
    </footer>
</div>
@endsection
