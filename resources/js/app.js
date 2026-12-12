import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { iniciarIconos } from './unt-icons';
import { iniciarCargas } from './cargas';
import { iniciarSeleccionMultiple } from './gestion-horarios/seleccion-multiple.mjs';

window.Alpine = Alpine;

/* Portada pública: pestañas, filtro de áreas y recorrido. */
Alpine.data('landing', () => ({
    tab: 0,
    area: 'todas',
    step: 0,
    section: window.location.hash || '#inicio',

    pick(index) {
        this.step = index;
    },

    moveTab(event, direction) {
        const tabs = [...event.currentTarget.querySelectorAll('[role="tab"]')];
        const current = tabs.indexOf(document.activeElement);
        if (direction === 'first') this.tab = 0;
        else if (direction === 'last') this.tab = tabs.length - 1;
        else this.tab = (current + direction + tabs.length) % tabs.length;
        this.$nextTick(() => tabs[this.tab]?.focus());
    },

    openModule(event, id) {
        if (this.area === 'todas') return;
        event.preventDefault();
        this.area = 'todas';
        this.$nextTick(() => {
            window.location.hash = id;
            document.getElementById(id)?.focus();
        });
    },
}));

const fontSizes = ['normal', 'grande', 'xl'];

const readingPreferences = () => ({
    dark: document.documentElement.dataset.theme === 'dark',
    contrast: document.documentElement.dataset.contrast === 'alto',
    size: document.documentElement.dataset.fontSize || 'normal',
    fontSizes,

    get fontIndex() {
        return Math.max(0, fontSizes.indexOf(this.size));
    },

    stepFont(delta) {
        this.setSize(fontSizes[Math.min(fontSizes.length - 1, Math.max(0, this.fontIndex + delta))]);
    },
    setTheme(dark) {
        this.dark = dark;
        this.savePreference('theme', 'portal-theme', dark ? 'dark' : 'light');
        this.$dispatch('portal-theme-changed', { dark });
    },
    toggleTheme() {
        this.setTheme(!this.dark);
    },
    setContrast(enabled) {
        this.contrast = enabled;
        this.savePreference('contrast', 'portal-contrast', enabled ? 'alto' : 'normal');
    },
    toggleContrast() {
        this.setContrast(!this.contrast);
    },
    setSize(size) {
        this.size = size;
        this.savePreference('fontSize', 'portal-font-size', size);
    },
    resetPreferences() {
        this.setTheme(false);
        this.setContrast(false);
        this.setSize('normal');
    },
    savePreference(datasetKey, storageKey, value) {
        document.documentElement.dataset[datasetKey] = value;
        try { localStorage.setItem(storageKey, value); } catch {}
    },
});

Alpine.data('readingPreferences', readingPreferences);

Alpine.data('profileEditor', (account) => ({
    profile: { ...account },
    draft: { ...account },
    errors: {},
    error: '',
    status: '',
    saving: false,

    open() {
        this.draft = { ...this.profile };
        this.errors = {};
        this.error = '';
        this.status = '';
        this.$el.showModal();
    },

    async save(form) {
        if (this.saving) return;

        this.errors = {};
        this.error = '';
        this.status = '';
        this.saving = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });

            if (response.status === 401 || response.status === 419) {
                this.error = 'Tu sesión venció. Vuelve a iniciar sesión para guardar los cambios.';
                return;
            }

            if (response.status === 422) {
                this.errors = (await response.json()).errors ?? {};
                this.error = 'Revisa los campos indicados.';
                this.$nextTick(() => this.$refs[this.errors.name ? 'name' : 'email'].focus());
                return;
            }

            if (!response.ok) throw new Error('Profile update failed');

            this.profile = await response.json();
            this.draft = { ...this.profile };
            this.status = 'Tus cambios se guardaron.';
            this.$dispatch('portal-profile-updated', this.profile);
        } catch {
            this.error = 'Ocurrió un problema al guardar. Vuelve a intentarlo.';
        } finally {
            this.saving = false;
        }
    },
}));

/* Portal autenticado: rol activo, búsqueda y acordeón. */
Alpine.data('portalHome', (config) => ({
    role: config.active,
    query: '',
    openArea: null,
    savingRole: false,
    roleStatus: '',
    roleError: '',

    get filtered() {
        const query = this.normalize(this.query.trim());
        return (config.search[this.role] ?? []).filter(({ searchText }) => this.normalize(searchText).includes(query));
    },
    get searchResults() {
        if (!this.query.trim()) return '';

        const count = this.filtered.length;
        return count === 1 ? '1 módulo encontrado' : `${count} módulos encontrados`;
    },

    normalize(value) {
        return value.toLocaleLowerCase('es').normalize('NFD').replace(/\p{M}/gu, '');
    },

    async setRole(role, label) {
        if (role === this.role || this.savingRole || !Object.hasOwn(config.search, role)) return;

        this.savingRole = true;
        this.roleError = '';
        this.roleStatus = 'Cambiando el rol activo.';

        try {
            const response = await fetch(config.roleUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
                body: JSON.stringify({ role }),
            });
            if (!response.ok || (await response.json()).role !== role) throw new Error('Role change failed');

            this.role = role;
            this.query = '';
            this.openArea = null;
            this.roleStatus = `Rol activo: ${label}.`;
            this.$dispatch('portal-role-changed', { label, role });
        } catch {
            this.roleStatus = '';
            this.roleError = 'El cambio de rol falló. Vuelve a intentarlo.';
        } finally {
            this.savingRole = false;
        }
    },
}));

Livewire.start();

iniciarIconos();
iniciarCargas(Livewire);
iniciarSeleccionMultiple();
