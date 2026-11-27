@push('styles')
    <link rel="stylesheet" href="{{ asset('css/seguimiento-egresado.css') }}">
@endpush

<x-app.module code="EGR" :title="$__env->yieldContent('title', 'Encuesta empresarial')"
    page="Encuesta empresarial" :private-page="true">
    <div class="sg sg-pub-contenido">
        @yield('content')
        <footer class="sg-footer">
            <div class="sg-footer-inner sg-pub-pie">{{ config('portal.institution') }}</div>
        </footer>
    </div>
</x-app.module>
