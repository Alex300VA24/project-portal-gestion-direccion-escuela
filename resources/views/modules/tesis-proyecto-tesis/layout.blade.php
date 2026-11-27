@php($navigation = require app_path('Modules/TesisProyectoTesis/navigation.php'))

@push('styles')
    @include('modules.tesis-proyecto-tesis.partials.estilos')
@endpush

<x-app.module code="TES" :navigation="$navigation"
    :title="$__env->yieldContent('titulo', 'Gestión de Tesis')" :page="$__env->yieldContent('page-label')" :role="$tesisNav['rolEtiqueta'] ?? null"
    brand-subtitle="Escuela de Ingeniería Informática" class="tz-body">
    <x-slot:topbarActions>
        @include('modules.tesis-proyecto-tesis.partials.notificaciones')
    </x-slot:topbarActions>
    <x-slot:accountLinks>
        @if ($tesisNav['cambiarRol'] ?? false)
            <a href="{{ route('tesis-proyecto-tesis.index', ['elegir' => 1]) }}"><x-app.icon name="switch" /> Cambiar rol</a>
        @endif
    </x-slot:accountLinks>

    <div class="tz-page">
        @if (session('status'))
            <div class="tz-alert is-success" role="status">{{ session('status') }}</div>
        @endif
        @if (session('aviso'))
            <div class="tz-alert is-warning" role="status">{{ session('aviso') }}</div>
        @endif
        @if (session('error'))
            <div class="tz-alert is-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="tz-alert is-danger" role="alert">
                <div>
                    <strong>Revisa los datos del formulario.</strong>
                    <ul>
                        @foreach ($errors->all() as $mensaje)
                            <li>{{ $mensaje }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('contenido')
    </div>
</x-app.module>
