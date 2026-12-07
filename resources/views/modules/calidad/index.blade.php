@extends('layouts.site')

@section('title', $module.' · '.config('portal.name'))
@section('site-body-class', 'institution-page calidad-entry')
@section('site-pattern', '')

@section('body')
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="institution-on-navy">
        <div class="calidad-entry-brand"><x-brand :href="route('landing')" /></div>
        <x-friso />
    </header>
    <main id="contenido" class="calidad-entry-main" tabindex="-1">
        <x-page-header :title="$module"
            description="Gestión de procesos, indicadores, evidencias y planes de mejora con los datos del portal." />

        @if (session('status'))
            <p class="institution-panel calidad-entry-status" role="status">{{ session('status') }}</p>
        @endif

        <x-btn :href="auth()->check() ? route('calidad.home') : route('login')">
            {{ auth()->check() ? 'Abrir módulo' : 'Iniciar sesión' }}
            <x-portal.module-icon d="M4 12h15m-6-6 6 6-6 6" :size="19" />
        </x-btn>

        <dl class="calidad-entry-meta">
            <div><dt>Ruta</dt><dd><code>{{ route('calidad.index', [], false) }}</code></dd></div>
            <div><dt>Esquema</dt><dd><code>{{ $schema }}</code></dd></div>
        </dl>
    </main>
@endsection
