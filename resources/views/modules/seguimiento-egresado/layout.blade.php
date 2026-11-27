@php
    $graduateArea = false;
@endphp

@php($navigation = require app_path('Modules/SeguimientoEgresado/navigation.php'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/seguimiento-egresado.css') }}">
@endpush

<x-app.module code="EGR" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'Inicio')" :page="$__env->yieldContent('section_name')">
    <x-slot:topbarActions>
        @guest
            <x-btn :href="route('login')">Iniciar sesión</x-btn>
        @endguest
    </x-slot:topbarActions>

    <div class="sg">
        @yield('content')
        @include('modules.seguimiento-egresado.partials.dialogo')
        @include('modules.seguimiento-egresado.partials.respuesta-dialogo')
        <footer class="sg-footer">
            <div class="sg-footer-inner">{{ config('portal.institution') }}</div>
        </footer>
    </div>
</x-app.module>
