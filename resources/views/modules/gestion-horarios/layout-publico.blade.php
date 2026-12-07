@php($navigation = require app_path('Modules/GestionHorarios/navigation.php'))

<x-app.module code="HOR" :navigation="$navigation" class="horarios-module">
    <div id="contenido-horarios">{{ $slot }}</div>
</x-app.module>
