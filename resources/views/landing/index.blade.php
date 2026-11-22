@extends('layouts.site')

@section('title', config('portal.name').' · '.config('portal.institution'))

@php
    $modules = config('portal.modules');
    $areas = config('portal.areas');
    $contact = config('portal.contact');
    $enter = route('dashboard');
    $areaCounts = collect($modules)->countBy('area');
    $arrow = 'M5 12h14M13 6l6 6-6 6';
    $lock = 'M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3';
    $mini = array_slice(array_keys($modules), 0, 6);
    $demoTiles = ['MAT', 'PMA', 'TES', 'PRA', 'BIE', 'SES', 'CAL', 'HOR'];
    $demoOn = config('portal.roles.alumno.modules');
@endphp

@section('body')
<div x-data="landing">
    <a class="skip-link" href="#modulos">Saltar a los módulos</a>

    <div class="landing-topbar">
        <div class="landing-wrap">
            <span>Ciudad Universitaria · Trujillo, Perú · {{ $contact['email'] }}</span>
            <nav aria-label="Ayuda"><a href="#contacto">Ayuda</a><a href="#portal">Accesibilidad</a></nav>
        </div>
    </div>

    <header class="landing-header">
        <div class="landing-wrap">
            <x-portal.brand variant="landing" />
            <nav class="landing-nav" aria-label="Secciones">
                <a href="#portal">El portal</a><a href="#modulos">Módulos</a><a href="#acceso">Cómo funciona</a><a href="#contacto">Contacto</a>
            </nav>
            <x-portal.btn variant="green" :href="$enter" class="btn-pill"><i><x-portal.module-icon :d="$arrow" :size="17" /></i>Ir al portal</x-portal.btn>
        </div>
    </header>

    <main>
        <section class="landing-hero" data-pause="hero" aria-labelledby="hero-title">
            <span class="blob blob-navy" style="width:760px;height:760px;right:-200px;top:-260px"></span>
            <span class="blob blob-mint" style="width:560px;height:560px;left:-180px;bottom:-240px;animation-delay:-9s"></span>
            <x-portal.redes-layer color="rgba(23,34,77,.10)" mask="radial-gradient(ellipse 70% 70% at 70% 40%, #000, transparent 75%)" />
            <span class="dots" aria-hidden="true"></span>
            <div class="landing-wrap">
                <div class="landing-hero-copy">
                    <h1 id="hero-title" class="rise">Los sistemas de la escuela, en <span class="hl">un solo portal</span>.</h1>
                    <p class="rise" style="--d:80ms">Un solo acceso para coordinar procesos académicos, calidad, seguimiento y servicios de la Dirección de Escuela de Ingeniería Informática.</p>
                    <div class="landing-actions rise" style="--d:160ms">
                        <x-portal.btn variant="green" :href="$enter">Entrar al portal <x-portal.module-icon :d="$arrow" :size="19" /></x-portal.btn>
                        <a class="play-link" href="#acceso"><i><x-portal.module-icon d="M8 5l11 7-11 7z" :size="22" /></i><span><strong>Cómo funciona</strong><small>Mira el recorrido en 3 pasos</small></span></a>
                    </div>
                    <p class="landing-note rise" style="--d:240ms"><x-portal.module-icon :d="$lock" :size="17" />El acceso respeta los permisos asignados a cada rol.</p>
                </div>
                <x-portal.orbit class="rise" style="--d:120ms" />
            </div>
        </section>

        <section id="portal" class="landing-portal" aria-labelledby="portal-title">
            <div class="landing-wrap">
                <div class="landing-blob">
                    @if (config('portal.images.escuela'))
                        <img src="{{ asset(config('portal.images.escuela')) }}" alt="">
                    @else
                        <x-portal.redes-layer color="rgba(125,229,186,.12)" />
                        <span class="glow"></span>
                    @endif
                    <div class="landing-preview" aria-hidden="true">
                        <h4>Hola, Lucía</h4>
                        <div class="pills"><span>Estudiante</span><span>Docente</span></div>
                        <div class="minis">@foreach ($mini as $code)<span><x-portal.module-icon :d="$modules[$code]['icon']" :size="22" /></span>@endforeach</div>
                    </div>
                    <span class="landing-chip">Módulos según tu rol</span>
                    <span class="landing-dot"></span>
                </div>
                <div>
                    <h2 id="portal-title">Cada perfil ve <span class="hl">lo suyo</span>.</h2>
                    <p class="lead">El portal reconoce tu rol y muestra solo los módulos que necesitas, sin menús que no te corresponden.</p>
                    <div class="landing-tabs-card">
                        <div class="landing-tablist" role="tablist" aria-label="Perfiles">
                            @foreach (config('portal.profiles') as $i => $profile)
                                <button type="button" role="tab" id="tab-{{ $i }}" aria-controls="panel-{{ $i }}" :aria-selected="tab === {{ $i }}" @click="tab = {{ $i }}">{{ $profile['label'] }}</button>
                            @endforeach
                        </div>
                        <div class="landing-panels">
                            @foreach (config('portal.profiles') as $i => $profile)
                                <div class="landing-panel" role="tabpanel" id="panel-{{ $i }}" aria-labelledby="tab-{{ $i }}" :class="{ 'is-active': tab === {{ $i }} }" :aria-hidden="tab !== {{ $i }}">
                                    <p>{{ $profile['desc'] }}</p>
                                    <div class="chips">@foreach ($profile['modules'] as $code)<span>{{ $modules[$code]['name'] }}</span>@endforeach</div>
                                    <a class="enter" href="{{ $enter }}" :tabindex="tab === {{ $i }} ? 0 : -1">Entrar como {{ \Illuminate\Support\Str::lower($profile['label']) }} <x-portal.module-icon :d="$arrow" :size="18" /></a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="modulos" class="landing-band" aria-labelledby="modulos-title">
            <div class="landing-band-card on-navy">
                <x-portal.redes-layer color="rgba(125,229,186,.09)" mask="linear-gradient(90deg, transparent, #000 55%)" />
                <span class="glow"></span><span class="circles"></span>
                <div class="landing-band-head">
                    <h2 id="modulos-title">Once sistemas, <span class="hl-mint">un solo portal</span>.</h2>
                    <x-portal.btn variant="mint" :href="$enter">Ir al portal <x-portal.module-icon :d="$arrow" :size="19" /></x-portal.btn>
                </div>
                <div class="landing-filters" role="group" aria-label="Filtrar por área">
                    <button type="button" :aria-pressed="area === 'todas'" @click="area = 'todas'">Todas <b>{{ count($modules) }}</b></button>
                    @foreach ($areas as $key => $a)
                        <button type="button" :aria-pressed="area === '{{ $key }}'" @click="area = '{{ $key }}'">{{ $a['name'] }} <b>{{ $areaCounts[$key] ?? 0 }}</b></button>
                    @endforeach
                </div>
            </div>
            <div class="landing-grid">
                @foreach ($modules as $code => $m)
                    <a class="landing-mod-card" href="{{ $enter }}" :class="{ 'is-dim': area !== 'todas' && area !== '{{ $m['area'] }}' }">
                        <span class="landing-mod-badge"><x-portal.module-icon :d="$m['icon']" :size="30" /></span>
                        <span class="code">{{ $code }}</span>
                        <h3>{{ $m['name'] }}</h3>
                        <p>{{ $m['desc'] }}</p>
                        <span class="go">Ingresar <x-portal.module-icon :d="$arrow" :size="16" /></span>
                    </a>
                @endforeach
                <div class="landing-mod-card is-cta">
                    <x-portal.redes-layer color="rgba(255,255,255,.12)" />
                    <h3>Tus módulos dependen de tu rol</h3>
                    <p>Ingresa y verás solo lo que tienes habilitado.</p>
                    <x-portal.btn variant="white" :href="$enter">Ir al portal</x-portal.btn>
                </div>
            </div>
        </section>

        <section id="acceso" class="landing-how" data-pause="how" aria-labelledby="how-title">
            <span class="blob blob-navy" style="width:620px;height:620px;right:-180px;top:10%"></span>
            <div class="landing-wrap">
                <div>
                    <h2 id="how-title">Entras una vez. <span class="hl">El portal hace el resto.</span></h2>
                    <div class="landing-steps">
                        @foreach ([['Inicias sesión', 'Con tu correo institucional @unitru.edu.pe.'], ['Reconoce tu rol', 'El portal identifica tus perfiles y tu módulo principal.'], ['Ves tus módulos', 'Solo los sistemas habilitados para ti, listos para abrir.']] as $i => $step)
                            <button type="button" class="landing-step" :class="{ 'is-active': step === {{ $i }} }" :aria-pressed="step === {{ $i }}" @click="pick({{ $i }})">
                                <b>0{{ $i + 1 }}</b><span><strong>{{ $step[0] }}</strong>{{ $step[1] }}</span><i aria-hidden="true"></i>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="landing-demo" aria-hidden="true">
                    <div class="landing-demo-seg"><span :class="{ 'is-on': step >= 0 }"></span><span :class="{ 'is-on': step >= 1 }"></span><span :class="{ 'is-on': step >= 2 }"></span></div>
                    <div class="landing-scenes">
                        <div class="landing-scene" :class="{ 'is-active': step === 0 }">
                            <strong>Iniciar sesión</strong>
                            <div class="field"><span class="typed">lucia@unitru.edu.pe</span></div>
                            <div class="field">••••••••••</div>
                        </div>
                        <div class="landing-scene" :class="{ 'is-active': step === 1 }">
                            <div class="who pop"><span class="av">LU</span><div><strong>Hola, Lucía</strong><br><small>Rol reconocido</small></div></div>
                            <div class="roles pop" style="--d:120ms"><span>Estudiante</span><span>Docente</span></div>
                        </div>
                        <div class="landing-scene" :class="{ 'is-active': step === 2 }">
                            <strong>Tus módulos <span class="chip-code">{{ count($demoOn) }}/{{ count($modules) }}</span></strong>
                            <div class="tiles">@foreach ($demoTiles as $k => $code)<span class="pop {{ in_array($code, $demoOn, true) ? 'on' : '' }}" style="--d:{{ $k * 70 }}ms"><x-portal.module-icon :d="$modules[$code]['icon']" :size="24" /></span>@endforeach</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-final" aria-labelledby="final-title">
            <div class="landing-final-card">
                <x-portal.redes-layer color="rgba(255,255,255,.12)" mask="linear-gradient(90deg, transparent 30%, #000)" />
                <span class="glow"></span>
                <h2 id="final-title">Tu acceso a la escuela empieza aquí.</h2>
                <div class="row">
                    <x-portal.btn variant="white" :href="$enter">Ir al portal <x-portal.module-icon :d="$arrow" :size="19" /></x-portal.btn>
                    <a class="help" href="#contacto">¿Problemas para ingresar?</a>
                </div>
            </div>
        </section>
    </main>

    <footer id="contacto" class="landing-footer">
        <x-portal.redes-layer color="rgba(125,229,186,.06)" mask="linear-gradient(90deg, transparent, #000)" />
        <div class="landing-wrap">
            <div><x-portal.brand variant="footer" /><p>Portal institucional para la gestión de la Dirección de Escuela de Ingeniería Informática.</p></div>
            <div><h3>Portal</h3><ul><li><a href="#portal">El portal</a></li><li><a href="#modulos">Módulos</a></li><li><a href="#acceso">Cómo funciona</a></li></ul></div>
            <div><h3>Escuela</h3><ul><li>Ingeniería Informática</li><li>{{ config('portal.institution') }}</li></ul></div>
            <div><h3>Contacto</h3><ul><li>{{ $contact['email'] }}</li><li>{{ $contact['phone'] }}</li><li>{{ $contact['location'] }}</li><li>{{ $contact['support'] }}</li></ul></div>
        </div>
        <div class="legal"><span>© {{ now()->year }} {{ config('portal.institution') }}. Todos los derechos reservados.</span><span>Portal EII</span></div>
    </footer>
</div>
@endsection
