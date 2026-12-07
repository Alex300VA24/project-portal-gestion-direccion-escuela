@php($navigation = require app_path('Modules/Bienestar/navigation.php'))

<x-app.module code="BIE" :navigation="$navigation" title="Datos de demostración requeridos"
    page="Datos de demostración" html-module="bienestar">
    <x-page-header title="Datos de demostración requeridos" />

    <div class="institution-panel institution-module-entry">
        <p>{!! $mensaje !!}</p>
        @if (!empty($detalle) && $detalle !== $mensaje)
            <p>Detalle técnico · {!! $detalle !!}</p>
        @endif
        <div>
            <p>Ejecuta este comando en la terminal de la aplicación.</p>
            <pre class="institution-command"><code>php artisan db:seed --class="App\Modules\Bienestar\Database\Seeders\BienestarDemoSeeder"</code></pre>
        </div>
        <div class="institution-actions">
            <x-btn :href="route('bienestar.index')">Volver a Bienestar</x-btn>
            <x-btn :href="route('bienestar.informacion.index')" variant="secondary">Ver normativa</x-btn>
        </div>
    </div>
</x-app.module>
