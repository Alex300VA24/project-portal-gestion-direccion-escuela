@php($navigation = require app_path('Modules/GestionPracticas/navigation.php'))

@push('styles')
    <style>
        .practicas-module .gp-aviso { margin: 0 0 20px; }
        .practicas-module .gp-aviso ul { margin: 6px 0 0; padding-left: 18px; font-size: 13px; }
        .quality-page-heading > div:first-child { flex: 1 1 auto; min-width: min(100%, 480px); }
        .quality-page-heading > .gp-actions { align-items: center; }
        .gp-body { padding: 20px 22px; }
        .gp-body > :first-child { margin-top: 0; }
        .gp-body > :last-child { margin-bottom: 0; }
        .gp-text { margin: 0; white-space: pre-line; overflow-wrap: anywhere; }
        .gp-lead { margin: 0 0 4px; color: var(--quality-muted); font-size: 14px; }
        .gp-stack { display: grid; gap: 18px; }
        .gp-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .gp-row-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; }
        .gp-row-actions form { display: contents; }
        .gp-form { display: grid; gap: 18px; padding: 22px; }
        .gp-form.is-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .gp-span { grid-column: 1 / -1; }
        .gp-field { display: grid; gap: 8px; align-content: start; }
        .gp-field > label, .gp-field > legend, .gp-label { color: var(--quality-ink); font-size: 14px; font-weight: 700; }
        .gp-field small { color: var(--quality-muted); font-size: 13px; }
        .gp-control { width: 100%; min-height: 56px; padding: 12px 14px; color: var(--quality-ink); background: var(--quality-surface); border: 1px solid #bbc2ce; border-radius: 10px; outline: 0; font: inherit; transition: border-color 160ms var(--portal-ease), box-shadow 160ms var(--portal-ease); }
        textarea.gp-control { min-height: 112px; resize: vertical; }
        .gp-control::placeholder { color: var(--quality-muted); opacity: 1; }
        .gp-control:hover { border-color: #7c8598; }
        .gp-control:focus { border-color: var(--portal-green); box-shadow: 0 0 0 3px rgba(13, 122, 80, .15); }
        .gp-control[aria-invalid="true"] { border-color: #a11d12; }
        .gp-control:disabled { color: var(--quality-muted); background: var(--quality-surface-alt); cursor: not-allowed; }
        input[type="file"].gp-control { padding: 14px; }
        .gp-error { margin: 0; color: #8e1a11; font-size: 13px; font-weight: 600; }
        .gp-grade { display: grid; grid-template-columns: minmax(0, 1fr) 140px; align-items: center; gap: 12px 16px; }
        .gp-grade .gp-control { min-height: 48px; text-align: right; font-family: var(--font-sans); }
        .gp-compact .quality-compact-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); column-gap: 22px; padding-bottom: 4px; }
        .gp-compact .quality-compact-list article { border-bottom: 0; }
        .gp-compact .quality-compact-list article > div { min-width: 0; }
        .gp-compact h3 { margin: 18px 0 6px; font-size: 14px; }
        .gp-compact .gp-body > h3:first-child { margin-top: 0; }
        .gp-compact .quality-compact-list small { margin: 0 0 2px; }
        .gp-compact .quality-compact-list strong { font-size: 14px; font-weight: 500; overflow-wrap: anywhere; }
        .gp-timeline { margin: 0; padding: 0; list-style: none; }
        .gp-timeline > li { padding: 14px 22px; border-bottom: 1px solid var(--quality-border); }
        .gp-timeline > li:last-child { border: 0; }
        .gp-timeline > li.is-pending { border-left: 4px solid var(--portal-danger); padding-left: 18px; }
        .gp-timeline small { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; margin-top: 6px; color: var(--quality-muted); font-size: 12px; }
        .gp-timeline p { margin: 0; white-space: pre-line; }
        .gp-steps { margin: 0; padding: 0; list-style: none; }
        .gp-steps > li { display: grid; grid-template-columns: 40px minmax(0, 1fr); gap: 0 16px; padding: 20px 22px; border-bottom: 1px solid var(--quality-border); }
        .gp-steps > li:last-child { border: 0; }
        .gp-steps .gp-paso { display: grid; width: 36px; height: 36px; place-items: center; color: #fff; background: var(--portal-green); border-radius: 999px; font: 600 14px var(--font-sans); }
        .gp-steps > li.is-pendiente .gp-paso { color: var(--quality-muted); background: var(--quality-surface-alt); border: 1px solid var(--quality-border); }
        .gp-steps h3 { margin: 6px 0 4px; font-size: 16px; }
        .gp-steps p { margin: 0 0 14px; color: var(--quality-muted); font-size: 14px; }
        .gp-check { display: flex; align-items: flex-start; gap: 10px; margin: 0 0 14px; color: var(--quality-ink); font-weight: 600; cursor: pointer; }
        .gp-check input { width: 20px; height: 20px; flex: none; margin-top: 1px; accent-color: var(--portal-green); }
        .institutional-primary:disabled, .institutional-secondary:disabled, button.quality-open-link:disabled { opacity: .5; cursor: not-allowed; transform: none; }
        .institutional-secondary { gap: 8px; }
        .institutional-secondary svg { width: 18px; height: 18px; flex: none; }
        button.institutional-primary, button.institutional-secondary { cursor: pointer; font: inherit; font-weight: 700; }
        button.institutional-primary { border: 0; }
        .institutional-primary, .institutional-secondary { min-height: 46px; }
        .institutional-secondary { color: var(--ink); background: var(--surface); border-color: var(--field); }
        .institutional-secondary.is-danger { color: var(--portal-danger); border-color: var(--portal-danger); }
        button.quality-open-link { color: var(--quality-green); background: transparent; cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; }
        button.quality-open-link.is-danger { color: var(--portal-danger); }
        button.quality-open-link:hover { border-color: currentColor; }
        a.gp-link { color: var(--quality-green); text-decoration: underline; text-underline-offset: 4px; text-decoration-thickness: 1px; overflow-wrap: anywhere; }
        .quality-indicator-row small { display: block; }
        .quality-indicator-row .quality-code + strong { margin-top: 7px; }
        html[data-theme="dark"] .gp-control { border-color: #8390aa; }
        html[data-theme="dark"] .gp-error, html[data-theme="dark"] .institutional-secondary.is-danger, html[data-theme="dark"] button.quality-open-link.is-danger { color: #ff9d92; }
        html[data-theme="dark"] .institutional-secondary.is-danger { border-color: #ff9d92; }
        html[data-contrast="alto"] .gp-control { border: 2px solid var(--quality-border); }
        @media (max-width: 760px) {
            .gp-form.is-two { grid-template-columns: 1fr; }
            .gp-grade { grid-template-columns: 1fr; }
            .gp-row-actions { justify-content: flex-start; }
        }
        @media (prefers-reduced-motion: reduce) { .gp-control { transition: none; } }
    </style>
@endpush

<x-app.module code="PRA" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'Gestión de Prácticas')" :page="$__env->yieldContent('page-label')" :home="route('gestion-practicas.panel')" class="practicas-module">
    <div class="quality-page">
        @include('modules.gestion-practicas.partials.mensajes')
        @yield('content')
    </div>
</x-app.module>
