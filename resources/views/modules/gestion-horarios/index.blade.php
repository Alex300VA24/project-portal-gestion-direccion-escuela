<!-- {{ $schema }} -->
@auth
<x-app-layout module="gestion-horarios">
        @if ($puedeAdministrar)
            <x-slot name="header"><h1>Gestión de Horarios</h1></x-slot>
        @endif
        <div class="portal-body quality-body" style="min-height:calc(100vh - 65px)">
            @include('modules.gestion-horarios.inicio-contenido')
        </div>
    </x-app-layout>
@else
    @component('modules.gestion-horarios.layout-publico')
        @include('modules.gestion-horarios.inicio-contenido')
    @endcomponent
@endauth
