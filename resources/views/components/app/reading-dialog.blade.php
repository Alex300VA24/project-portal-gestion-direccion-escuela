<dialog id="institution-reading-dialog" class="institution-reading-dialog" aria-labelledby="institution-reading-title"
    x-data="readingPreferences" @portal-theme-changed.window="dark = $event.detail.dark"
    @portal-open-reading-preferences.window="$el.showModal()" @click.self="$el.close()">
    <div class="institution-reading-panel">
        <header>
            <h2 id="institution-reading-title">Accesibilidad</h2>
            <x-btn variant="icon" @click="$el.closest('dialog').close()" aria-label="Cerrar" autofocus>
                <x-portal.module-icon d="m6 6 12 12M18 6 6 18" :size="20" />
            </x-btn>
        </header>
        <div class="institution-reading-row">
            <div>
                <strong>Tamaño de letra</strong>
                <small aria-live="polite" x-text="['Normal', 'Grande (115%)', 'Muy grande (130%)'][fontIndex]">Normal</small>
            </div>
            <div class="institution-actions">
                <x-btn variant="icon" @click="stepFont(-1)" ::disabled="fontIndex === 0" aria-label="Disminuir tamaño de letra">A&minus;</x-btn>
                <x-btn variant="icon" @click="stepFont(1)" ::disabled="fontIndex === fontSizes.length - 1" aria-label="Aumentar tamaño de letra">A+</x-btn>
            </div>
        </div>
        <div class="institution-reading-row">
            <x-switch label="Alto contraste" ::aria-checked="contrast.toString()" @click="toggleContrast()" />
        </div>
        <div class="institution-reading-row">
            <x-switch label="Tema oscuro" ::aria-checked="dark.toString()" @click="toggleTheme()" />
        </div>
        <x-btn variant="secondary" @click="resetPreferences()">
            <x-app.icon name="reset" :size="17" /> Restablecer preferencias
        </x-btn>
    </div>
</dialog>
