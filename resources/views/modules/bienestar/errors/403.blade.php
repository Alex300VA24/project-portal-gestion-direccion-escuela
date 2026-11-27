@php($navigation = require app_path('Modules/Bienestar/navigation.php'))

<x-app.module code="BIE" :navigation="$navigation" title="Acceso restringido" page="Acceso restringido" html-module="bienestar">
    <x-slot:topbarActions>
        @guest
            <x-btn :href="route('login')">Iniciar sesión</x-btn>
        @endguest
    </x-slot:topbarActions>

    <x-page-header title="Acceso restringido"
        description="No dispones de los privilegios necesarios para acceder a este recurso institucional. En estricto resguardo de la confidencialidad estudiantil (Ley N° 29733 de Protección de Datos Personales), este apartado se encuentra limitado a los roles autorizados." />

    <div class="institution-panel institution-module-entry">
        <p>Si requieres acceso o consideras que se trata de una inconsistencia en tus credenciales, comunícate con la Secretaría de Bienestar de la Escuela de Informática.</p>
        <div class="institution-actions">
            <x-btn :href="route('bienestar.index')">Volver a Bienestar</x-btn>
            <x-btn :href="route('dashboard')" variant="secondary">Ir al portal</x-btn>
        </div>
    </div>
</x-app.module>
