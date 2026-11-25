/* Matrícula No Regular — comportamiento interactivo (sin dependencias) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const norm = s => (s || '').toString().normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  /* ---------- Toasts ---------- */
  window.toast = function (msg, type) {
    const box = $('#toasts'); if (!box) return;
    const t = document.createElement('div');
    t.className = 'toast' + (type === 'err' ? ' err' : '');
    t.innerHTML = '<svg class="i"><use href="#i-check"/></svg><span></span>';
    t.querySelector('span').textContent = msg;
    box.appendChild(t);
    setTimeout(() => { t.style.transition = '.3s'; t.style.opacity = 0; setTimeout(() => t.remove(), 300); }, 3800);
  };
  const flash = $('#toasts') && $('#toasts').dataset.flash;
  if (flash) window.toast(flash);

  /* ---------- Tema ---------- */
  const root = document.documentElement, themeBtn = $('#themeBtn');
  const paintTheme = () => { const d = root.dataset.theme === 'dark'; if (themeBtn) themeBtn.innerHTML = '<svg class="i"><use href="#i-' + (d ? 'sun' : 'moon') + '"/></svg>'; document.dispatchEvent(new Event('themechange')); };
  if (themeBtn) themeBtn.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
    paintTheme();
  });
  paintTheme();

  /* ---------- Menú móvil ---------- */
  const side = $('#side'), scrim = $('#scrim');
  const toggleSide = open => { side.classList.toggle('open', open); scrim.classList.toggle('open', open); };
  if ($('#menuBtn')) $('#menuBtn').addEventListener('click', () => toggleSide(true));
  if (scrim) scrim.addEventListener('click', () => toggleSide(false));

  /* ---------- Notificaciones ---------- */
  const bell = $('#bellBtn'), pop = $('#bellPop');
  if (bell) bell.addEventListener('click', e => { e.stopPropagation(); pop.classList.toggle('open'); });
  document.addEventListener('click', e => { if (pop && !pop.contains(e.target)) pop.classList.remove('open'); });

  /* ---------- Búsqueda global ---------- */
  const input = $('#searchInput'), results = $('#results');
  let timer, idx = -1;
  const chipCls = { 'Riesgo alto': 'alto', 'En seguimiento': 'seg', 'Sin contacto': 'sin', 'Regularizado': 'reg' };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  async function doSearch() {
    const q = input.value.trim();
    if (q.length < 2) { results.classList.remove('open'); return; }
    try {
      const r = await fetch(APP.buscar + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
      const data = await r.json(); idx = -1;
      results.innerHTML = data.length ? data.map(d =>
        `<a href="${esc(d.url)}"><span class="avatar">${esc(d.nombre.split(' ').slice(0, 2).map(w => w[0]).join(''))}</span>
         <div style="flex:1;min-width:0"><b>${esc(d.nombre)}</b><div class="small muted">${esc(d.codigo)} · ${esc(d.curso)}</div></div>
         <span class="chip ${chipCls[d.estado] || 'sin'}">${esc(d.estado)}</span></a>`).join('')
        : '<div class="empty">Sin resultados para “' + esc(q) + '”</div>';
      results.classList.add('open');
    } catch (e) { /* sin red */ }
  }
  if (input) {
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(doSearch, 180); });
    input.addEventListener('keydown', e => {
      const items = $$('a', results);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (!items.length) return;
        idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items.forEach((a, i) => a.classList.toggle('sel', i === idx));
      } else if (e.key === 'Enter' && items.length) { e.preventDefault(); (items[idx] || items[0]).click(); }
      else if (e.key === 'Escape') { results.classList.remove('open'); input.blur(); }
    });
    document.addEventListener('click', e => { if (!$('#search').contains(e.target)) results.classList.remove('open'); });
  }
  document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); input && input.focus(); }
  });

  /* ---------- Modales ---------- */
  const openModal = el => { el.classList.add('open'); const f = el.querySelector('input:not([type=hidden]),select,textarea'); f && setTimeout(() => f.focus(), 50); };
  const closeModal = el => el.classList.remove('open');
  document.addEventListener('click', e => {
    const op = e.target.closest('[data-open]'); if (op) { e.preventDefault(); openModal($(op.dataset.open)); }
    const cl = e.target.closest('[data-close]'); if (cl) closeModal(cl.closest('.overlay'));
    if (e.target.classList && e.target.classList.contains('overlay')) closeModal(e.target);
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.overlay.open').forEach(closeModal); });

  /* ---------- Confirmación antes de acciones destructivas ---------- */
  let pending = null;
  document.addEventListener('submit', e => {
    const f = e.target; if (!f.dataset.confirm || f.dataset.ok) return;
    e.preventDefault(); pending = f;
    $('#confirmTitle').textContent = f.dataset.confirmTitle || '¿Estás seguro?';
    $('#confirmText').textContent = f.dataset.confirm;
    openModal($('#confirm'));
  });
  if ($('#confirmOk')) $('#confirmOk').addEventListener('click', () => { if (pending) { pending.dataset.ok = '1'; closeModal($('#confirm')); pending.submit(); } });

  /* ---------- Descartar alertas ---------- */
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-dismiss]'); if (!b) return;
    e.preventDefault();
    await fetch(APP.descartar + '/' + encodeURIComponent(b.dataset.dismiss) + '/descartar', { method: 'POST', headers: { 'X-CSRF-TOKEN': APP.csrf, Accept: 'application/json' } });
    const row = b.closest('.alert-item'); row.style.transition = '.2s'; row.style.opacity = 0;
    setTimeout(() => { row.remove(); window.toast('Alerta descartada'); }, 200);
  });

  /* ---------- Cambio de estado/motivo en línea ---------- */
  const stCls = { 'Riesgo alto': 'alto', 'En seguimiento': 'seg', 'Sin contacto': 'sin', 'Regularizado': 'reg' };
  document.addEventListener('change', async e => {
    const s = e.target.closest('select[data-patch]'); if (!s) return;
    const wrap = s.closest('.stwrap');
    const body = new FormData(); body.append(s.dataset.patch, s.value); body.append('_method', 'PATCH');
    try {
      const r = await fetch(s.dataset.url, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': APP.csrf, Accept: 'application/json' } });
      if (!r.ok) throw 0;
      if (wrap) { ['alto', 'seg', 'sin', 'reg'].forEach(c => { s.classList.remove(c); wrap.classList.remove(c); }); s.classList.add(stCls[s.value]); wrap.classList.add(stCls[s.value]); }
      const tr = s.closest('tr'); if (tr && s.dataset.patch === 'estado') tr.dataset.estado = s.value;
      if (tr && s.dataset.patch === 'motivo') tr.dataset.motivo = s.value;
      window.toast('Cambio guardado: ' + s.value);
      document.dispatchEvent(new Event('rowschanged'));
    } catch (_) { window.toast('No se pudo guardar el cambio', 'err'); }
  });

  /* ---------- Tablas: filtros, orden y contador ---------- */
  $$('[data-table]').forEach(box => {
    const tbody = $('tbody', box), rows = $$('tr[data-row]', tbody), counter = $('[data-count]', box.closest('.card') || document), empty = $('[data-empty]', box);
    const f = { q: '', ciclo: '', motivo: '', estado: '' };
    const apply = () => {
      let n = 0;
      rows.forEach(r => {
        const ok = (!f.q || norm(r.dataset.search).includes(norm(f.q))) && (!f.ciclo || r.dataset.ciclo === f.ciclo)
          && (!f.motivo || r.dataset.motivo === f.motivo) && (!f.estado || r.dataset.estado === f.estado);
        r.hidden = !ok; if (ok) n++;
      });
      if (counter) counter.textContent = n + (n === 1 ? ' caso' : ' casos');
      if (empty) empty.hidden = n !== 0;
    };
    $$('[data-filter]').forEach(el => {
      const ev = el.tagName === 'INPUT' ? 'input' : 'change';
      el.addEventListener(ev, () => { f[el.dataset.filter] = el.value; apply(); });
    });
    $$('[data-chip]').forEach(b => b.addEventListener('click', () => {
      $$('[data-chip]').forEach(x => x.classList.toggle('on', x === b)); f.estado = b.dataset.chip; apply();
    }));
    const reset = $('[data-reset]'); if (reset) reset.addEventListener('click', () => {
      Object.keys(f).forEach(k => f[k] = ''); $$('[data-filter]').forEach(el => el.value = '');
      $$('[data-chip]').forEach((x, i) => x.classList.toggle('on', i === 0)); apply(); window.toast('Filtros restablecidos');
    });
    $$('th.sort', box).forEach((th, ci) => th.addEventListener('click', () => {
      const key = th.dataset.sort, dir = th.dataset.dir === 'asc' ? 'desc' : 'asc';
      $$('th.sort', box).forEach(x => delete x.dataset.dir); th.dataset.dir = dir;
      const sorted = rows.slice().sort((a, b) => {
        const A = a.dataset[key], B = b.dataset[key], na = parseFloat(A), nb = parseFloat(B);
        const c = !isNaN(na) && !isNaN(nb) ? na - nb : A.localeCompare(B, 'es');
        return dir === 'asc' ? c : -c;
      });
      sorted.forEach(r => tbody.appendChild(r));
    }));
    document.addEventListener('rowschanged', apply);
    apply();
  });

  /* ---------- Bitácora: filtro por categoría + selector de alumno ---------- */
  $$('[data-cat]').forEach(b => b.addEventListener('click', () => {
    $$('[data-cat]').forEach(x => x.classList.toggle('on', x === b));
    let n = 0;
    $$('.entry[data-categoria]').forEach(en => { const ok = !b.dataset.cat || en.dataset.categoria === b.dataset.cat; en.hidden = !ok; if (ok) n++; });
    const e = $('#noEntries'); if (e) e.hidden = n !== 0;
  }));
  const pick = $('#studentPick'); if (pick) pick.addEventListener('change', () => { location.href = pick.value; });

  /* ---------- Reabrir modal si hubo errores de validación ---------- */
  const reopen = $('[data-reopen]'); if (reopen) openModal($(reopen.dataset.reopen));

  /* ---------- Auto-submit de filtros GET ---------- */
  $$('form[data-auto] select, form[data-auto] input[type=date]').forEach(el => el.addEventListener('change', () => el.form.submit()));

  /* ---------- Gráficos SVG ---------- */
  const NS = 'http://www.w3.org/2000/svg';
  const el = (n, a = {}, p) => { const e = document.createElementNS(NS, n); for (const k in a) e.setAttribute(k, a[k]); if (p) p.appendChild(e); return e; };
  const tip = $('#tip');
  const showTip = (e, html) => { tip.innerHTML = html; tip.style.opacity = 1; tip.style.left = Math.min(e.clientX + 14, innerWidth - 270) + 'px'; tip.style.top = (e.clientY + 14) + 'px'; };
  const hideTip = () => { tip.style.opacity = 0; };
  const COLORS = ['var(--c1)', 'var(--c2)', 'var(--c3)', 'var(--c4)', 'var(--c5)', 'var(--c6)', 'var(--c7)', 'var(--c8)'];
  const cssv = v => getComputedStyle(root).getPropertyValue(v).trim();

  function hbars(host, data) {
    host.innerHTML = '';
    if (!data.length) { host.innerHTML = '<div class="empty-state">Sin datos para los filtros elegidos</div>'; return; }
    const rowH = 38, w = 560, lw = 215, h = data.length * rowH + 8, max = Math.max(...data.map(d => d.casos), 1);
    const svg = el('svg', { viewBox: `0 0 ${w} ${h}`, width: '100%', role: 'img', 'aria-label': 'Casos por curso' }, host);
    data.forEach((d, i) => {
      const y = i * rowH + 4, bw = Math.max((w - lw - 40) * d.casos / max, 4);
      const name = d.curso.length > 29 ? d.curso.slice(0, 28) + '…' : d.curso;
      const t = el('text', { x: 0, y: y + 21, fill: cssv('--ink'), 'font-size': 12.5 }, svg); t.textContent = name;
      const bar = el('rect', { x: lw, y: y + 6, width: bw, height: 20, rx: 6, fill: cssv('--terra'), style: 'cursor:pointer' }, svg);
      const v = el('text', { x: lw + bw + 8, y: y + 21, fill: cssv('--brown'), 'font-size': 12.5, 'font-weight': 700 }, svg); v.textContent = d.casos;
      bar.addEventListener('mousemove', e => showTip(e, `<b>${esc(d.curso)}</b><br>${d.casos} caso(s) · ${String(d.indice).replace('.', ',')} % del total<br>Ciclo ${d.ciclo} · ${d.regularizados} regularizado(s)`));
      bar.addEventListener('mouseleave', hideTip);
    });
  }

  function vbars(host, obj, label) {
    host.innerHTML = '';
    const keys = Object.keys(obj); if (!keys.length) { host.innerHTML = '<div class="empty-state">Sin datos</div>'; return; }
    const w = 420, h = 200, pad = 28, max = Math.max(...Object.values(obj), 1), bw = (w - pad * 2) / keys.length;
    const svg = el('svg', { viewBox: `0 0 ${w} ${h}`, width: '100%', role: 'img', 'aria-label': label }, host);
    el('line', { x1: pad, x2: w - pad, y1: h - 28, y2: h - 28, stroke: cssv('--line') }, svg);
    keys.forEach((k, i) => {
      const v = obj[k], bh = (h - 64) * v / max, x = pad + i * bw + bw * .2, y = h - 28 - bh;
      const r = el('rect', { x, y, width: bw * .6, height: bh, rx: 6, fill: cssv('--c2'), style: 'cursor:pointer' }, svg);
      const t = el('text', { x: x + bw * .3, y: y - 6, 'text-anchor': 'middle', fill: cssv('--brown'), 'font-size': 12, 'font-weight': 700 }, svg); t.textContent = v;
      const l = el('text', { x: x + bw * .3, y: h - 10, 'text-anchor': 'middle', fill: cssv('--muted'), 'font-size': 11.5 }, svg); l.textContent = k;
      r.addEventListener('mousemove', e => showTip(e, `${label}: <b>${esc(k)}</b><br>${v} caso(s)`)); r.addEventListener('mouseleave', hideTip);
    });
  }

  function donut(host, legendHost, obj, centerLabel) {
    host.innerHTML = ''; legendHost.innerHTML = '';
    const keys = Object.keys(obj), total = keys.reduce((s, k) => s + obj[k], 0);
    const size = 190, R = 78, r = 54, c = size / 2;
    const svg = el('svg', { viewBox: `0 0 ${size} ${size}`, width: size, height: size, role: 'img', 'aria-label': 'Motivos de no regularidad' }, host);
    if (!total) { el('circle', { cx: c, cy: c, r: (R + r) / 2, fill: 'none', stroke: cssv('--sand'), 'stroke-width': R - r }, svg); }
    let a0 = -Math.PI / 2;
    keys.forEach((k, i) => {
      const v = obj[k], frac = v / total, a1 = a0 + frac * Math.PI * 2 - (keys.length > 1 ? .02 : 0);
      const col = COLORS[i % COLORS.length], large = a1 - a0 > Math.PI ? 1 : 0;
      const p = (rad, a) => [c + rad * Math.cos(a), c + rad * Math.sin(a)];
      let d;
      if (keys.length === 1) d = `M${c},${c - R} A${R},${R} 0 1 1 ${c - .01},${c - R} L${c - .01},${c - r} A${r},${r} 0 1 0 ${c},${c - r} Z`;
      else { const [x1, y1] = p(R, a0), [x2, y2] = p(R, a1), [x3, y3] = p(r, a1), [x4, y4] = p(r, a0); d = `M${x1},${y1} A${R},${R} 0 ${large} 1 ${x2},${y2} L${x3},${y3} A${r},${r} 0 ${large} 0 ${x4},${y4} Z`; }
      const path = el('path', { d, fill: col, style: 'cursor:pointer' }, svg);
      path.addEventListener('mousemove', e => showTip(e, `<b>${esc(k)}</b><br>${v} (${(frac * 100).toFixed(1).replace('.', ',')} %)`)); path.addEventListener('mouseleave', hideTip);
      a0 += frac * Math.PI * 2;
      legendHost.insertAdjacentHTML('beforeend', `<span><i style="background:${col}"></i>${esc(k)}<b>${v}</b></span>`);
    });
    const n = el('text', { x: c, y: c + 6, 'text-anchor': 'middle', 'font-size': 30, 'font-weight': 700, fill: cssv('--brown'), style: 'font-family:var(--serif)' }, svg); n.textContent = total;
    const s = el('text', { x: c, y: c + 24, 'text-anchor': 'middle', 'font-size': 11.5, fill: cssv('--muted') }, svg); s.textContent = centerLabel;
  }

  const dataEl = $('#chart-data');
  if (dataEl) {
    const D = JSON.parse(dataEl.textContent);
    const draw = () => {
      hbars($('#chCursos'), D.cursos);
      donut($('#chMotivos'), $('#lgMotivos'), D.motivos, 'casos');
      vbars($('#chCiclos'), D.ciclos, 'Ciclo');
      donut($('#chEstados'), $('#lgEstados'), D.estados, 'casos');
    };
    draw(); document.addEventListener('themechange', draw);
  }

  const printBtn = $('[data-print]'); if (printBtn) printBtn.addEventListener('click', () => window.print());
})();
