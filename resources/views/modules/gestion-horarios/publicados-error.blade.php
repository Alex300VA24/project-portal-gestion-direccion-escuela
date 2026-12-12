<x-app-layout module="gestion-horarios">
    <section class="quality-page gh-ui gh-lectura-page">
        @include('modules.gestion-horarios.ui-estilos')
        @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Consulta de horarios', 'icono' => 'published'])

        <div class="quality-alert" role="alert">No se pudo consultar los horarios publicados. Intente nuevamente o contacte con soporte.</div>
        <a class="institutional-primary" href="{{ route('gestion-horarios.consulta-publicados') }}">Volver a intentar</a>
    </section>
</x-app-layout>
