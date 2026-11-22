@extends('layouts.site')

@section('title', 'Inicio · '.config('portal.name'))
@section('body-class', 'portal-app')

@php
    $arrowDiag = 'M7 17L17 7M8 7h9v9';
    $arrow = 'M5 12h14M13 6l6 6-6 6';
    $foto = $user->profile_photo_url ?? config('portal.images.usuario_por_defecto');
    $config = [
        'active' => $activeRole,
        'byRole' => (object) $byRole,
        'roleUrl' => route('portal.role'),
        'csrf' => csrf_token(),
    ];
@endphp

@section('body')
<span class="blob blob-navy" style="width:760px;height:760px;right:-200px;top:-260px"></span>
<span class="blob blob-mint" style="width:560px;height:560px;left:-180px;bottom:-240px;animation-delay:-9s"></span>
<x-portal.redes-layer color="rgba(23,34,77,.08)" mask="radial-gradient(ellipse 70% 50% at 70% 0%, #000, transparent 75%)" style="position:absolute;height:720px" />
<div class="landing-topbar">
    <div class="landing-wrap">
        <span>Ciudad Universitaria · Trujillo, Perú · {{ config('portal.contact.email') }}</span>
        <nav aria-label="Ayuda"><a href="{{ route('landing') }}">Ver página de inicio</a></nav>
    </div>
</div>
<div x-data="portalHome(@js($config))" class="portal-wrap">
    <a class="skip-link" href="#modulos-lista">Saltar a mis módulos</a>

    <header class="portal-top rise">
        <x-portal.brand variant="portal" :href="route('dashboard')" />
        <nav class="portal-nav" aria-label="Portal">
            <a class="is-active" href="{{ route('dashboard') }}" aria-current="page">Inicio</a>
            <a href="#modulos-lista">Mis módulos</a>
            <a href="#preferencias">Preferencias</a>
            <a href="{{ route('landing') }}">Ayuda</a>
        </nav>
        <div class="portal-user">
            <a class="portal-account" href="{{ route('profile.edit') }}">
                <span class="portal-avatar">@if ($foto)<img src="{{ $foto }}" alt="">@else{{ $initials }}@endif</span>
                <span class="n">{{ $user->name }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="portal-logout" type="submit" aria-label="Cerrar sesión"><x-portal.module-icon d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" :size="20" /></button>
            </form>
        </div>
    </header>

    <section class="portal-greet rise" style="--d:60ms" aria-labelledby="saludo">
        <div>
            <h1 id="saludo">Hola, <span class="hl">{{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}</span></h1>
            @if (count($roles) > 0)
                <div class="portal-roles">
                    <span id="rol-label">Rol activo</span>
                    @if (count($roles) === 1)
                        <span class="portal-role-fixed">{{ $byRole[$roles[0]]['label'] }} <b>{{ count($byRole[$roles[0]]['modules']) }}</b></span>
                    @else
                        <div role="group" aria-labelledby="rol-label" style="display:contents">
                            @foreach ($roles as $role)
                                <button type="button" :aria-pressed="role === @js($role)" @click="setRole(@js($role))">{{ $byRole[$role]['label'] }} <b>{{ count($byRole[$role]['modules']) }}</b></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
        @if (count($roles) > 0)
            <div class="portal-stats">
                <div class="portal-stat"><i><x-portal.module-icon d="M5 12.5l4.5 4.5L19 7.5" :size="22" /></i><div><strong :class="flip ? 'swap-a' : 'swap-b'" x-text="current.modules.length"></strong><small>Habilitados</small></div></div>
                <div class="portal-stat"><i><x-portal.module-icon d="M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3" :size="22" /></i><div><strong :class="flip ? 'swap-a' : 'swap-b'" x-text="current.locked.length"></strong><small>Sin acceso</small></div></div>
                <div class="portal-stat"><i><x-portal.module-icon d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" :size="22" /></i><div><strong :class="flip ? 'swap-a' : 'swap-b'" x-text="areasEnabled"></strong><small>Áreas con acceso</small></div></div>
            </div>
        @endif
    </section>

    @if (count($roles) === 0)
        <div class="portal-card" style="margin-bottom:80px">
            <x-portal.empty-state title="Tu cuenta aún no tiene un rol asignado" icon="M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1zM8 11V8a4 4 0 0 1 8 0v3">
                Pide a la Dirección de Escuela que te asigne un rol para ver tus módulos.
            </x-portal.empty-state>
        </div>
    @else
    <div class="portal-bento">
        <article class="portal-card is-navy area-perfil portal-profile" style="--d:120ms">
            <x-portal.redes-layer color="rgba(125,229,186,.11)" /><span class="glow"></span>
            <span class="portal-profile-badge">@if ($foto)<img src="{{ $foto }}" alt="">@else{{ $initials }}@endif</span>
            <div>
                <h2>{{ $user->name }}</h2>
                <span class="mail">{{ $user->email }}</span>
                <span class="role-chip" x-text="current.label"></span>
            </div>
        </article>

        <article class="portal-card area-principal" style="--d:180ms" x-show="main" aria-labelledby="principal-title">
            <template x-if="main">
                <div style="display:contents">
                    <svg class="bigicon module-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="main.icon"/></svg>
                    <div :class="flip ? 'swap-a' : 'swap-b'">
                        <div class="top">
                            <span class="badge"><svg class="module-icon" width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path :d="main.icon"/></svg></span>
                            <span>Módulo principal de tu rol de <b x-text="current.label"></b></span>
                            <a class="round-btn arrow-btn" :href="main.url" aria-label="Abrir módulo principal"><x-portal.module-icon :d="$arrowDiag" :size="19" /></a>
                        </div>
                        <p class="chip-code" style="margin-top:22px" x-text="main.code"></p>
                        <h3 id="principal-title" x-text="main.name"></h3>
                        <p class="d" x-text="main.desc"></p>
                    </div>
                    <div class="row">
                        <a class="btn btn-green" :href="main.url">Ingresar al módulo <x-portal.module-icon :d="$arrow" :size="19" /></a>
                        <div class="also" x-show="current.modules.length > 1">También:
                            <template x-for="m in current.modules.slice(1, 4)" :key="m.code"><a :href="m.url" x-text="m.name"></a></template>
                        </div>
                    </div>
                </div>
            </template>
        </article>

        <article class="portal-card is-navy area-cobertura" style="--d:240ms" aria-labelledby="cobertura-title">
            <x-portal.redes-layer color="rgba(125,229,186,.10)" /><span class="glow"></span>
            <div class="head"><h2 id="cobertura-title">Tu acceso por área</h2><b x-text="current.modules.length + '/{{ $total }}'"></b></div>
            <div class="cov">
                <template x-for="a in current.coverage" :key="a.name">
                    <div class="cov-row">
                        <div class="l"><svg class="module-icon" width="17" height="17" viewBox="0 0 24 24" aria-hidden="true"><path :d="a.icon"/></svg><span style="margin-left:0;color:inherit;font:inherit" x-text="a.name"></span><span x-text="a.enabled + '/' + a.total"></span></div>
                        <div class="cov-bar" aria-hidden="true"><template x-for="(on, i) in a.segments" :key="i"><i :class="{ on }" :style="`--i:${i}`"></i></template></div>
                    </div>
                </template>
            </div>
        </article>

        <section id="modulos-lista" class="portal-card area-modulos" style="--d:300ms" aria-labelledby="mis-modulos">
            <div class="portal-mods-head">
                <h2 id="mis-modulos">Tus módulos <small x-text="filtered.length + ' de ' + current.modules.length"></small></h2>
                <label class="portal-search"><span class="sr-only">Buscar en tus módulos</span><x-portal.module-icon d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" :size="17" /><input type="search" x-model="query" placeholder="Buscar módulo"></label>
            </div>
            <div class="portal-tiles" :class="{ 'is-b': flip }" x-show="filtered.length">
                <template x-for="(m, i) in filtered" :key="role + m.code">
                    <a class="portal-tile" :href="m.url" :style="`--i:${i}`">
                        <span class="ic"><svg class="module-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path :d="m.icon"/></svg></span>
                        <span class="arr"><x-portal.module-icon :d="$arrowDiag" :size="20" /></span>
                        <strong x-text="m.name"></strong>
                        <p x-text="m.desc"></p>
                        <span class="meta"><span x-text="m.area_name"></span><b x-text="m.code"></b></span>
                    </a>
                </template>
            </div>
            <x-portal.empty-state x-show="!filtered.length" x-cloak title="Ningún módulo coincide">Prueba con otro nombre, código o área.</x-portal.empty-state>

            <div class="locked-card">
                <h3>Sin acceso con este rol</h3>
                <p class="locked-all" x-show="!current.locked.length">Tu rol tiene acceso a los {{ $total }} módulos.</p>
                <template x-for="[area, items] in lockedByArea" :key="area">
                    <div class="acc-area">
                        <button type="button" :aria-expanded="open === area" @click="open = open === area ? null : area">
                            <span x-text="area + ' · ' + items.length"></span><x-portal.module-icon d="M6 9l6 6 6-6" :size="16" />
                        </button>
                        <div class="acc-body" :class="{ 'is-open': open === area }"><div><ul>
                            <template x-for="m in items" :key="m.code"><li><b x-text="m.name"></b><small x-text="'Disponible para: ' + m.available_for.join(', ')"></small></li></template>
                        </ul></div></div>
                    </div>
                </template>
            </div>
        </section>

        <aside id="preferencias" class="portal-card area-pref" style="--d:360ms" aria-labelledby="pref-title">
            <h2 id="pref-title">Preferencias de lectura</h2>
            <div class="pref-list">
                <div class="pref-row"><span id="pref-dark">Tema oscuro</span><button type="button" class="switch" role="switch" aria-labelledby="pref-dark" :aria-checked="dark" @click="toggleTheme()"></button></div>
                <div class="pref-row"><span id="pref-contrast">Alto contraste</span><button type="button" class="switch" role="switch" aria-labelledby="pref-contrast" :aria-checked="contrast" @click="toggleContrast()"></button></div>
                <div class="pref-row"><span>Tamaño de texto</span>
                    <div class="sizes" role="group" aria-label="Tamaño de texto">
                        <button type="button" :aria-pressed="size === 'normal'" @click="setSize('normal')" aria-label="Normal">A</button>
                        <button type="button" :aria-pressed="size === 'grande'" @click="setSize('grande')" aria-label="Grande">A+</button>
                        <button type="button" :aria-pressed="size === 'xl'" @click="setSize('xl')" aria-label="Muy grande">A++</button>
                    </div>
                </div>
            </div>
        </aside>
    </div>
    @endif
</div>
@endsection
