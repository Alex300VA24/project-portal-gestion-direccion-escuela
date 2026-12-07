<div class="login-shell">
    <aside class="login-context escena" aria-label="{{ config('portal.name') }}">
        <x-brand class="login-brand" subtitle="Escuela de Ingeniería Informática · UNT" />
        <x-friso />

        <div class="login-context-copy">
            <h2>Una sola identidad para toda la gestión de <em>la Escuela.</em></h2>
            <p>Ingresa con tu cuenta institucional y continúa en los módulos habilitados para tu rol.</p>
        </div>

        <x-escena-edificio />
    </aside>

    <main id="contenido" class="login-panel" tabindex="-1">
        <a class="login-back" href="{{ route('landing') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
            Regresar
        </a>
        <div class="login-form-frame">
            @if ($escudo = config('portal.images.escudo'))
                <div class="login-crest" aria-hidden="true"><img src="{{ asset($escudo) }}" width="128" height="91" alt=""></div>
            @endif
            {{ $slot }}
        </div>
        <x-sello-sede class="login-watermark" />
    </main>
</div>
