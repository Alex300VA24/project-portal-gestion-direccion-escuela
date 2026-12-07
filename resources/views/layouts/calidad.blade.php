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
        (() => {
            const openers = new WeakMap();
            const closeDialog = (dialog) => {
                if (!dialog?.open || dialog.classList.contains('is-closing')) return;
                const restoreFocus = () => {
                    dialog.classList.remove('is-closing');
                    dialog.close();
                    openers.get(dialog)?.focus({ preventScroll: true });
                };

                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    restoreFocus();
                    return;
                }

                dialog.classList.add('is-closing');
                window.setTimeout(restoreFocus, 150);
            };

            document.addEventListener('click', (event) => {
                const open = event.target.closest('[data-detail-open]');
                if (open) {
                    const dialog = document.getElementById(open.dataset.detailOpen);
                    if (!dialog || dialog.open) return;
                    document.querySelectorAll('dialog.q-detail[open]').forEach((current) => current.close());
                    openers.set(dialog, open);
                    dialog.showModal();
                    requestAnimationFrame(() => dialog.querySelector('[data-detail-close]')?.focus({ preventScroll: true }));
                    return;
                }

                const close = event.target.closest('[data-detail-close]');
                if (close) {
                    closeDialog(close.closest('dialog'));
                    return;
                }

                if (event.target instanceof HTMLDialogElement && event.target.classList.contains('q-detail')) {
                    const bounds = event.target.getBoundingClientRect();
                    const outside = event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom;
                    if (outside) closeDialog(event.target);
                }
            });

            document.addEventListener('cancel', (event) => {
                if (!event.target.matches('dialog.q-detail')) return;
                event.preventDefault();
                closeDialog(event.target);
            }, true);
        })();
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
