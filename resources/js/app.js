import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Alpine = Alpine;

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Landing: pestañas, filtro de áreas y demo. Pausa lo continuo fuera de pantalla. */
Alpine.data('landing', () => ({
    tab: 0,
    area: 'todas',
    step: 0,
    lastPick: 0,
    timer: null,
    visible: true,

    init() {
        const hero = this.$root.querySelector('[data-pause="hero"]');
        const how = this.$root.querySelector('[data-pause="how"]');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                entry.target.classList.toggle('is-paused', !entry.isIntersecting);
                if (entry.target === how) {
                    this.visible = entry.isIntersecting;
                }
            });
        });

        [hero, how].filter(Boolean).forEach((el) => observer.observe(el));

        this.timer = setInterval(() => {
            if (reducedMotion() || !this.visible || Date.now() - this.lastPick < 9000) {
                return;
            }
            this.step = (this.step + 1) % 3;
        }, 4200);
    },

    destroy() {
        clearInterval(this.timer);
    },

    pick(index) {
        this.step = index;
        this.lastPick = Date.now();
    },
}));

/* Portal autenticado: rol activo, búsqueda, acordeón y preferencias de lectura. */
Alpine.data('portalHome', (config) => ({
    role: config.active,
    byRole: config.byRole,
    roleUrl: config.roleUrl,
    csrf: config.csrf,
    query: '',
    open: null,
    flip: false,
    dark: document.documentElement.dataset.theme === 'dark',
    contrast: document.documentElement.dataset.contrast === 'alto',
    size: document.documentElement.dataset.fontSize || 'normal',

    get current() {
        return this.byRole[this.role] || { label: '', modules: [], locked: [], coverage: [] };
    },
    get main() {
        return this.current.modules[0] || null;
    },
    get filtered() {
        const q = this.query.trim().toLowerCase();
        return this.current.modules.filter((m) => !q || `${m.name} ${m.desc} ${m.code} ${m.area_name}`.toLowerCase().includes(q));
    },
    get lockedByArea() {
        const groups = {};
        this.current.locked.forEach((m) => { (groups[m.area_name] ||= []).push(m); });
        return Object.entries(groups);
    },
    get areasEnabled() {
        return this.current.coverage.filter((a) => a.enabled > 0).length;
    },

    setRole(role) {
        if (role === this.role || !this.byRole[role]) {
            return;
        }
        this.role = role;
        this.query = '';
        this.open = null;
        this.flip = !this.flip;

        fetch(this.roleUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf },
            body: JSON.stringify({ role }),
        }).catch(() => {});
    },

    toggleTheme() {
        this.dark = !this.dark;
        document.documentElement.dataset.theme = this.dark ? 'dark' : 'light';
        localStorage.setItem('portal-theme', document.documentElement.dataset.theme);
    },
    toggleContrast() {
        this.contrast = !this.contrast;
        document.documentElement.dataset.contrast = this.contrast ? 'alto' : 'normal';
        localStorage.setItem('portal-contrast', document.documentElement.dataset.contrast);
    },
    setSize(size) {
        this.size = size;
        document.documentElement.dataset.fontSize = size;
        localStorage.setItem('portal-font-size', size);
    },
}));

Livewire.start();
