<x-app-layout module="gestion-horarios">
    <section class="quality-page gh-ui gh-interface-page">
        @include('modules.gestion-horarios.ui-estilos')
        @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Ambientes acadÃ©micos', 'icono' => 'rooms', 'grupoRuta' => 'gestion-horarios.recursos', 'grupoNombre' => 'Recursos acadÃ©micos'])

        @livewire(\App\Modules\GestionHorarios\Livewire\CatalogoAmbientesSede::class)
    </section>
</x-app-layout>
