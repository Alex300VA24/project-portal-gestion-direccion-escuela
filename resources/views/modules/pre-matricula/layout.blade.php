@php
    $user = auth()->user();
    $inicio = $user->hasRole('alumno') ? route('pre-matricula.alumno.index')
        : ($user->hasAnyRole(['director_escuela', 'secretaria']) ? route('pre-matricula.coordinacion.index') : route('pre-matricula.index'));
@endphp

@php($navigation = require app_path('Modules/PreMatricula/navigation.php'))

@push('styles')
    @include('modules.pre-matricula.partials.estilos')
@endpush

<x-app.module code="PMA" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'Pre Matrícula')" :page="$__env->yieldContent('page-label')" :home="$inicio">
    <div class="quality-page">
        @if (session('status'))
            <div class="pm-flash is-success" role="status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg><span>{{ session('status') }}</span></div>
        @endif
        @if (session('error'))
            <div class="pm-flash is-danger" role="alert"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 17h.01"/></svg><span>{{ session('error') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="pm-flash is-danger" role="alert"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 17h.01"/></svg><ul>@foreach ($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </div>
</x-app.module>
