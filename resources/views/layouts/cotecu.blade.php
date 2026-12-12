@php($navigation = require app_path('Modules/Cotecu/navigation.php'))

{{-- Breadcrumb intermedio opcional (mismos pasos que el layout de
     bienestar): quien lo necesita define @section('breadcrumb-label'). --}}
@php($breadcrumbLabel = $__env->yieldContent('breadcrumb-label', null))
@php($parentPage = $breadcrumbLabel ? ['label' => $breadcrumbLabel, 'href' => $__env->yieldContent('breadcrumb-url')] : null)

<style>
    {{-- Botones de acción/registro más grandes en todo el módulo;
         .cotecu-subir marca los botones "Subir ..." que quedan
         intactos. --}}
    .institutional-primary:not(.cotecu-subir),
    .institutional-secondary:not(.cotecu-subir) {
        padding: .75rem 1.3rem;
    }
</style>

<x-app.module code="COT" :navigation="$navigation"
    :parentPage="$parentPage"
    :title="$__env->yieldContent('title', 'COTECU')" :page="$__env->yieldContent('page-label')">
    @yield('content')
</x-app.module>
