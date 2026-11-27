@inject('portalAccess', 'App\Services\Portal\PortalAccessService')

@php
    $calidadNavigation = require app_path('Modules/Calidad/navigation.php');
    $calidadTitle = $__env->yieldContent('title', 'Calidad');
    $calidadPage = $__env->yieldContent('page-label', $calidadTitle);
    $calidadRole = $portalAccess->activeRole(auth()->user(), session('portal.active_role'));
    $calidadRoleLabel = $calidadRole ? $portalAccess->label($calidadRole) : 'Usuario institucional';
    $calidadBreadcrumbs = [
        ['label' => 'Portal', 'href' => route('dashboard')],
        ['label' => 'Calidad', 'href' => route('calidad.home')],
        ['label' => $calidadPage],
    ];
@endphp

@push('scripts')
    <script>
        document.addEventListener('click', (event) => {
            const open = event.target.closest('[data-detail-open]');
            if (open) {
                document.getElementById(open.dataset.detailOpen)?.showModal();
                return;
            }

            const close = event.target.closest('[data-detail-close]');
            if (close) {
                close.closest('dialog')?.close();
                return;
            }

            if (event.target instanceof HTMLDialogElement && event.target.classList.contains('q-detail')) {
                event.target.close();
            }
        });
    </script>
@endpush

<x-app.shell :title="$calidadTitle.' · Calidad'" module="Calidad" module-code="CAL" :home="route('calidad.home')"
    :navigation="$calidadNavigation" :breadcrumbs="$calidadBreadcrumbs" :role="$calidadRoleLabel"
    :module-description="config('portal.modules.CAL.desc')" collapsible-navigation reading-controls class="calidad-module">

    @if (!($databaseReady ?? true))
        <div class="quality-alert" role="status">
            <x-calidad.icon name="warning" />
            <div><strong>La estructura de Calidad aún no está disponible.</strong><span>La interfaz mostrará datos cuando PostgreSQL tenga las tablas modulares.</span></div>
        </div>
    @endif
    @if (session('status'))
        <div class="quality-flash is-success" role="status"><x-calidad.icon name="check" /><span>{{ session('status') }}</span></div>
    @endif
    @if ($errors->any())
        <div class="quality-flash is-danger" role="alert">
            <x-calidad.icon name="warning" />
            <div><strong>No se pudo guardar.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        </div>
    @endif

    @yield('content')
</x-app.shell>
