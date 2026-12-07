{{-- Único contenedor para las páginas administrativas del módulo. --}}
<x-app-layout module="gestion-horarios">
    <div class="portal-body quality-body" style="min-height:calc(100vh - 65px)">
        @if (isset($componente))
            @livewire($componente)
        @else
            @include($vistaContenido)
        @endif
    </div>
</x-app-layout>
