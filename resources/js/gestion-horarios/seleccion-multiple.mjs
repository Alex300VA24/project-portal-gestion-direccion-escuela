export class SeleccionMultiple {
    constructor() { this.anchor = null; this.value = true; this.visited = new Set(); }
    start(id, checked) { this.value = !checked; this.visited.clear(); return this.visit(id); }
    visit(id) { if (this.visited.has(id)) return null; this.visited.add(id); return this.value; }
    range(ids, id) {
        const from = ids.indexOf(this.anchor), to = ids.indexOf(id);
        return from < 0 || to < 0 ? [id] : ids.slice(Math.min(from, to), Math.max(from, to) + 1);
    }
}

export function iniciarSeleccionMultiple(doc = document) {
    let active = null;
    let handledInput = null;
    const models = new WeakMap();
    const model = root => {
        if (!models.has(root)) models.set(root, new SeleccionMultiple());
        return models.get(root);
    };
    const items = root => [...root.querySelectorAll('input[type="checkbox"][data-gh-item]')].filter(i => !i.disabled);
    const rootFor = target => target.closest?.('[data-gh-selection]');
    const itemFor = target => target.closest?.('input[data-gh-item]') ?? target.closest?.('[data-gh-cell]')?.querySelector('input[data-gh-item]');
    const count = root => {
        const owner = root.closest('[wire\\:id]');
        const state = root.dataset.ghField && owner ? doc.defaultView?.Livewire?.find(owner.getAttribute('wire:id'))?.get(root.dataset.ghField) : null;
        const n = Array.isArray(state) ? state.filter(value => !root.dataset.ghExcludedDay || !String(value).endsWith(':'+root.dataset.ghExcludedDay)).length : items(root).filter(i => i.checked).length;
        root.querySelectorAll('[data-gh-count]').forEach(el => { el.textContent = String(n); });
    };
    const set = (input, checked) => {
        if (input.disabled || input.checked === checked) return;
        input.checked = checked;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        count(rootFor(input));
    };
    const range = (root, input, state) => {
        const current = items(root), ids = current.map(i => i.value);
        model(root).range(ids, input.value).forEach(id => set(current.find(i => i.value === id), state));
    };
    doc.addEventListener('pointerdown', e => {
        if (e.button !== 0 || e.pointerType === 'touch') { handledInput = null; return; }
        const input = itemFor(e.target), root = input && rootFor(input);
        if (!root || input.disabled) return;
        handledInput = input;
        e.preventDefault();
        input.focus({ preventScroll: true });
        const selection = model(root), checked = !input.checked;
        if (e.shiftKey) range(root, input, checked);
        selection.start(input.value, input.checked);
        selection.value = checked;
        set(input, checked);
        selection.anchor = input.value;
        active = { root, selection };
    });
    doc.addEventListener('pointerover', e => {
        if (!active || !(e.buttons & 1)) return;
        const input = itemFor(e.target);
        if (!input || input.disabled || rootFor(input) !== active.root) return;
        const state = active.selection.visit(input.value);
        if (state !== null) set(input, state);
    });
    const stop = () => { active = null; };
    doc.addEventListener('pointerup', stop);
    doc.addEventListener('pointercancel', stop);
    doc.defaultView?.addEventListener('blur', stop);
    doc.addEventListener('selectstart', e => { if (active) e.preventDefault(); });
    doc.addEventListener('dragstart', e => { if (active) e.preventDefault(); });
    doc.addEventListener('click', e => {
        const root = rootFor(e.target);
        if (!root) return;
        const input = itemFor(e.target);
        if (input && e.detail > 0 && handledInput === input) { handledInput = null; e.preventDefault(); return; }
        const action = e.target.closest('[data-gh-select]');
        if (!action) return;
        const group = action.dataset.ghGroup, value = action.dataset.ghValue;
        items(root).filter(i => !group || i.dataset[group] === value).forEach(i => set(i, action.dataset.ghSelect !== 'clear'));
        count(root);
    });
    doc.addEventListener('change', e => {
        const root = rootFor(e.target);
        if (root) count(root);
    });
    doc.addEventListener('keydown', e => {
        const input = itemFor(e.target), root = input && rootFor(input);
        if (!root || input.disabled) return;
        const current = items(root), index = current.indexOf(input);
        const delta = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
        if (delta || e.key === 'Home' || e.key === 'End') {
            e.preventDefault();
            const next = current[e.key === 'Home' ? 0 : e.key === 'End' ? current.length - 1 : Math.max(0, Math.min(current.length - 1, index + delta))];
            if (e.shiftKey) { if (!model(root).anchor) model(root).anchor = input.value; range(root, next, true); }
            else model(root).anchor = next.value;
            next.focus();
        } else if (e.key === ' ' && e.shiftKey) {
            e.preventDefault(); range(root, input, !input.checked);
        } else if (e.key === ' ') model(root).anchor = input.value;
    });
    doc.addEventListener('livewire:navigated', () => doc.querySelectorAll('[data-gh-selection]').forEach(count));
    doc.querySelectorAll('[data-gh-selection]').forEach(count);
}
