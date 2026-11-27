<div class="login-shell">
    <aside class="login-context" aria-label="{{ config('portal.name') }}">
        <x-brand class="login-brand" subtitle="Escuela de Ingeniería Informática · UNT" />
        <x-friso />

        <div class="login-context-copy">
            <h2>Una sola identidad para toda la gestión.</h2>
            <p>Ingresa con tu cuenta institucional y continúa en los módulos habilitados para tu rol.</p>
            <ul>
                @foreach (['Acceso centralizado a '.count(config('portal.modules')).' módulos',
                    'Permisos según tu rol en la escuela', 'Información institucional compartida'] as $benefit)
                    <li><x-portal.module-icon d="m5 12 4 4L19 6" />{{ $benefit }}</li>
                @endforeach
            </ul>
        </div>

        <x-sello class="login-context-seal" decorative />
        <p class="login-affiliation">{{ config('portal.institution') }} · Facultad de Ingeniería</p>
    </aside>

    <main id="contenido" class="login-panel" tabindex="-1">
        <a class="login-back" href="{{ route('landing') }}">
            <x-portal.module-icon d="M19 12H5m6-6-6 6 6 6" />
            Web institucional
        </a>
        <div class="login-form-frame">
            {{ $slot }}
        </div>
        <p class="login-footer">© {{ now()->year }} Escuela de Ingeniería Informática · {{ config('portal.institution') }}</p>
    </main>
</div>
