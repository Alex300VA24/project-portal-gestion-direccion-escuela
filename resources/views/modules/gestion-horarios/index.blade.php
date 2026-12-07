<!-- {{ $schema }} -->
@auth
    <x-app-layout module="gestion-horarios">
        @include('modules.gestion-horarios.inicio-contenido')
    </x-app-layout>
@else
    @component('modules.gestion-horarios.layout-publico')
        @include('modules.gestion-horarios.inicio-contenido')
    @endcomponent
@endauth
