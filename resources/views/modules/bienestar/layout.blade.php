@php
    $breadcrumbLabel = $__env->yieldContent('breadcrumb-label');
    $parentPage = $breadcrumbLabel ? ['label' => $breadcrumbLabel, 'href' => $__env->yieldContent('breadcrumb-url')] : null;
@endphp

@php($navigation = require app_path('Modules/Bienestar/navigation.php'))

@push('styles')
    <style>
        :root {
            --unt-azul: #17224d;
            --unt-azul-oscuro: #0f1838;
            --u-noche: #17224d;
            --unt-dorado: #7de5ba;
            --unt-dorado-oscuro: #0d7a50;
            --u-dorado-texto: #09613f;
            --unt-negro: #0f1838;
            --unt-fondo-suave: #f4f4ef;
            --u-papel: #f4f5f1;
            --unt-texto: #141a33;
            --unt-texto-suave: #4a5170;
            --unt-borde: #dfe3ea;
        }

        body.quality-body {
            background-color: var(--unt-fondo-suave) !important;
            color: var(--unt-texto) !important;
            font-family: var(--portal-font-sans) !important;
        }

        h1, h2, .font-unt-title {
            font-family: var(--portal-font-display) !important;
            color: var(--unt-azul-tinta) !important;
        }

        h3 { font-family: var(--portal-font-sans) !important; }

        /* Utilidades de Componentes UNT */
        .btn-unt-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: var(--unt-azul) !important;
            color: #ffffff !important;
            border-radius: 7px !important;
            font-weight: 700 !important;
            font-size: 0.75rem !important;
            padding: 0.55rem 1rem !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
            transition: all 160ms ease !important;
            border: 1px solid transparent !important;
            cursor: pointer;
            text-decoration: none !important;
        }

        .btn-unt-primary:hover {
            background-color: var(--unt-azul-oscuro) !important;
            color: #ffffff !important;
            box-shadow: 0 8px 24px rgba(18, 55, 123, 0.18) !important;
            transform: translateY(-1px);
        }

        .btn-unt-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: var(--unt-dorado) !important;
            color: var(--unt-negro) !important;
            border-radius: 7px !important;
            font-weight: 700 !important;
            font-size: 0.75rem !important;
            padding: 0.55rem 1rem !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
            transition: all 160ms ease !important;
            border: 1px solid transparent !important;
            cursor: pointer;
            text-decoration: none !important;
        }

        .btn-unt-secondary:hover {
            background-color: var(--unt-dorado-oscuro) !important;
            color: var(--unt-negro) !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(189, 142, 7, 0.25) !important;
        }

        .btn-unt-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: var(--unt-superficie) !important;
            color: var(--unt-azul-tinta) !important;
            border: 1.5px solid var(--unt-azul-tinta) !important;
            border-radius: 7px !important;
            font-weight: 700 !important;
            font-size: 0.75rem !important;
            padding: 0.5rem 0.875rem !important;
            transition: all 160ms ease !important;
            cursor: pointer;
            text-decoration: none !important;
        }

        .btn-unt-outline:hover {
            background-color: var(--unt-azul) !important;
            color: #ffffff !important;
        }

        .card-unt {
            background-color: var(--unt-superficie) !important;
            border: 1px solid var(--unt-borde) !important;
            border-radius: 12px !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
            transition: all 200ms ease !important;
        }

        .card-unt:hover {
            box-shadow: 0 8px 24px rgba(18, 55, 123, 0.18) !important;
            border-color: #cbd5e1 !important;
        }

        .card-unt-editorial {
            background-color: var(--u-papel) !important;
            border: 1px solid var(--unt-dorado) !important;
            border-radius: 12px !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
        }

        .text-unt-dorado-accessible {
            color: var(--u-dorado-texto) !important;
            font-weight: 700;
        }
    </style>
@endpush

<x-app.module code="BIE" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'Bienestar')" :page="$__env->yieldContent('page-label')"
    :parent-page="$parentPage" html-module="bienestar" class="bienestar-module">
    <x-slot:topbarActions>
        @auth
            @include('modules.bienestar.partials.avisos')
        @else
            <x-btn :href="route('login')">Iniciar sesión</x-btn>
        @endauth
    </x-slot:topbarActions>

    @if (session('status'))
        <div class="aviso aviso-ok" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any() && ! old('_modal'))
        <ul class="aviso aviso-error" role="alert">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    @yield('content')

    @include('modules.bienestar.partials.modales')
    @auth
        @include('modules.bienestar.partials.avisos-vivo')
    @endauth
</x-app.module>
