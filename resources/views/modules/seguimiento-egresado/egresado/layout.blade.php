@php
    $graduateArea = true;
    $identidad = \App\Modules\SeguimientoEgresado\Services\Accesos\SesionAcceso::desde(request())->egresado();
    $esEgresado = $identidad?->perfil === \App\Modules\SeguimientoEgresado\Support\Accesos\Perfil::Egresado;
    $footerLinks = $esEgresado && auth()->guest()
        ? [['label' => 'Iniciar sesión en el portal', 'href' => route('login')]]
        : [];
@endphp

@php($navigation = require app_path('Modules/SeguimientoEgresado/navigation.php'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/seguimiento-egresado.css') }}">
    @include('modules.seguimiento-egresado.egresado._estilos')
@endpush

<x-app.module code="EGR" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'Mi seguimiento')" :page="$__env->yieldContent('page-label')"
    :home="$esEgresado ? route('seguimiento-egresado.egresado.inicio') : '#contenido'"
    :footer-links="$footerLinks" :private-page="true">
    <div class="sg sgs-scope">
        @yield('content')
        @include('modules.seguimiento-egresado.partials.dialogo')
        <footer class="sg-footer"><span>{{ config('portal.institution') }}</span></footer>
    </div>
</x-app.module>
