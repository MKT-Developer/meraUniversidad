/**
 * Dashboard mensual de capacitación (docs/funcionalidades/dashboard-mensual.md). JS nativo, sin
 * dependencias: pide al servidor los datos ya filtrados de la vista y arma las pestañas.
 * Estados por curso: c completo · e falta evaluación · p en curso · n sin iniciar.
 */
const app = document.getElementById('md-app');

const TAB_LABELS = {
    ranking: 'Ranking', resumen: 'Resumen', prioridades: 'Prioridades', calificaciones: 'Calificaciones',
    ritmo: 'Ritmo y horas', cursos: 'Cursos y horas', localidades: 'Localidades', areas: 'Áreas',
    personas: 'Colaboradores', riesgo: 'Riesgo',
};
const STATUS = { c: 'Completo', e: 'Falta evaluación', p: 'En curso', n: 'Sin iniciar' };

const state = { data: null, tab: null, params: {}, sort: {}, cut: null, peopleFilter: null };

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pct = (v) => `${(v * 100).toFixed(1)} %`;
const num = (v, d = 0) => Number(v ?? 0).toLocaleString('es-MX', { minimumFractionDigits: d, maximumFractionDigits: d });
const money = (v) => Number(v).toLocaleString('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
const bar = (v) => {
    const c = state.data.ranking_colors;
    const cls = v < c.red_below ? 'bd' : v < c.yellow_below ? 'wn' : '';
    return `<div class="md-bar ${cls}"><i style="width:${Math.round(v * 100)}%"></i></div>`;
};

/* ---------- Cargando: aviso y bloqueo de clics ---------- */
let busy = false;
const overlay = (() => {
    const el = document.createElement('div');
    el.className = 'md-overlay';
    el.hidden = true;
    el.setAttribute('role', 'status');
    el.innerHTML = '<span>Cargando…</span>';
    document.body.appendChild(el);
    return el;
})();
function setBusy(on, text = 'Cargando…') {
    busy = on;
    document.body.classList.toggle('md-busy', on);
    overlay.querySelector('span').textContent = text;
    overlay.hidden = !on;
}
/** Muestra el aviso, deja que el navegador lo pinte y luego hace el trabajo pesado. Ignora clics repetidos. */
function withBusy(fn, text) {
    if (busy) return;
    setBusy(true, text);
    requestAnimationFrame(() => setTimeout(async () => {
        try { await fn(); } finally { setBusy(false); }
    }, 20));
}

async function load() {
    const url = new URL(app.dataset.url, window.location.origin);
    Object.entries(state.params).forEach(([k, v]) => v && url.searchParams.set(k, v));
    const first = !state.data;
    document.getElementById('md-loading').hidden = !first;
    if (!first) setBusy(true, 'Cargando datos…');
    let res;
    try {
        res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    } catch {
        res = { ok: false };
    } finally {
        document.getElementById('md-loading').hidden = true;
        setBusy(false);
    }
    if (!res.ok) {
        document.getElementById('md-panel').innerHTML = '<p class="md-empty">No se pudo cargar el tablero. Vuelve a intentar.</p>';
        return;
    }
    state.data = await res.json();
    const tabs = state.data.view.tabs;
    if (!tabs.includes(state.tab)) state.tab = tabs[0];
    renderSelectors();
    renderTabs();
    renderPanel();
}

/* ---------- Selectores (solo vistas internas) ---------- */
function renderSelectors() {
    const box = document.getElementById('md-selectors');
    const d = state.data;
    const selectors = d.view.selectors || [];
    const isPreview = Boolean(state.params.ver_como);
    if (!selectors.length && !isPreview) { box.hidden = true; return; }

    const preview = JSON.parse(app.dataset.preview || '[]');
    const areas = [...new Set(d.persons.map((p) => p.area))].sort((a, b) => a.localeCompare(b, 'es'));
    let html = '';

    if (preview.length) {
        html += `<label>Ver como<select data-param="ver_como"><option value="">Vista interna</option>${preview.map((v) =>
            `<option value="${esc(v.slug)}" ${state.params.ver_como === v.slug ? 'selected' : ''}>${esc(v.title)}</option>`).join('')}</select></label>`;
    }
    if (!isPreview && selectors.includes('localidad')) {
        html += `<label>Localidad<select data-param="localidad"><option value="">MERA, todas las localidades</option>${d.localities.map((l) =>
            `<option ${state.params.localidad === l ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select></label>`;
    }
    if (!isPreview && selectors.includes('area') && (d.view.locality || state.params.localidad)) {
        const allAreas = state.params.area ? (state.areas || areas) : areas;
        state.areas = allAreas;
        html += `<label>Área o centro de trabajo<select data-param="area"><option value="">Todas</option>${allAreas.map((a) =>
            `<option ${state.params.area === a ? 'selected' : ''}>${esc(a)}</option>`).join('')}</select></label>`;
    }
    if (isPreview) html += '<span class="md-preview-note">Así lo recibe el destinatario: solo sus datos y sus pestañas.</span>';

    box.innerHTML = html;
    box.hidden = false;
    box.querySelectorAll('select').forEach((s) => s.addEventListener('change', () => {
        if (busy) return;
        state.params[s.dataset.param] = s.value;
        if (s.dataset.param === 'localidad') { state.params.area = ''; state.areas = null; }
        if (s.dataset.param === 'ver_como') { state.params.localidad = ''; state.params.area = ''; state.areas = null; }
        load();
    }));
}

function renderTabs() {
    const nav = document.getElementById('md-tabs');
    nav.innerHTML = state.data.view.tabs.map((t) =>
        `<button type="button" role="tab" data-tab="${t}" aria-selected="${t === state.tab}">${esc(tabLabel(t))}</button>`).join('');
    nav.hidden = false;
    nav.querySelectorAll('button').forEach((b) => b.addEventListener('click', () => {
        if (b.dataset.tab === state.tab) return;
        withBusy(() => { state.tab = b.dataset.tab; renderTabs(); renderPanel(); window.scrollTo({ top: 0 }); });
    }));
}

const tabLabel = (t) => (t === 'areas' && state.data.filter.area ? 'Departamentos' : TAB_LABELS[t] || t);

function renderPanel() {
    const panel = document.getElementById('md-panel');
    const fn = { ranking, resumen, prioridades, calificaciones, ritmo, cursos, personas, riesgo, localidades: () => groups('locality'), areas: () => groups(groupField()) }[state.tab];
    panel.innerHTML = fn ? fn() : `<p class="md-empty">La pestaña «${esc(tabLabel(state.tab))}» se agrega en la siguiente entrega.</p>`;
    bindPanel(panel);
}

/** Campo para agrupar: en Corporativo, área (y departamento dentro de un área); en localidades, centro. */
const groupField = () => (state.data.filter.area && state.data.filter.locality === 'Corporativo' ? 'department' : 'area');

/* ---------- Cálculos sobre las personas recibidas ---------- */
function personStats(p) {
    const st = Object.values(p.courses).map((c) => c[0]);
    return {
        assigned: st.length,
        complete: st.filter((s) => s === 'c').length,
        missing: st.includes('e'),
        pending: st.some((s) => s !== 'c'),
        left: st.filter((s) => s !== 'c').length,
    };
}

/* ---------- Pestañas ---------- */
function ranking() {
    const d = state.data;
    const useAreas = d.view.type === 'area';
    const rows = useAreas ? d.ranking_areas : d.ranking;
    const mine = useAreas ? d.filter.area : d.filter.locality;
    const idx = rows.findIndex((r) => r.name === mine);
    let hero = '';
    if (idx >= 0) {
        const me = rows[idx];
        const msg = idx < 3 ? '¡Felicidades! Están entre los tres primeros lugares.'
            : me.pct >= d.ranking_colors.yellow_below ? 'Van muy bien: sigan así para subir posiciones.'
                : 'Todavía hay cursos pendientes: cada curso terminado suma para subir en el ranking.';
        hero = `<div class="md-card md-hero"><div class="pos">${idx + 1}°</div><div><b>${esc(me.name)} · ${pct(me.pct)}</b><p>${msg}</p></div></div>`;
    }
    const top = rows.slice(0, 3).map((r, i) => `<div class="md-k"><div class="l">${i + 1}° lugar</div><div class="v">${pct(r.pct)}</div><div class="s">${esc(r.name)} · ${num(r.people)} colaboradores</div></div>`).join('');
    return `${hero}<h2>Los tres con más avance</h2><div class="md-kpis">${top}</div>
        <h2>${useAreas ? 'Áreas de Corporativo' : 'Localidades'}</h2>
        <div class="md-card md-scroll"><table class="md-table"><thead><tr><th>#</th><th>Nombre</th><th class="r">Colaboradores</th><th>Avance</th><th class="r">%</th></tr></thead><tbody>
        ${rows.map((r, i) => `<tr class="${r.name === mine ? 'me' : ''}"><td>${i + 1}</td><td>${esc(r.name)}</td><td class="r">${num(r.people)}</td><td>${bar(r.pct)}</td><td class="r">${pct(r.pct)}</td></tr>`).join('')}
        </tbody></table></div>
        <p class="md-note">Avance = cursos completos entre cursos asignados, solo en los cursos que comparten todas las localidades. Completo = 100 % y su evaluación.</p>`;
}

function resumen() {
    const d = state.data;
    const s = d.summary;
    const pending = d.courses.map((c, i) => ({ ...c, i, pending: c.assigned - c.complete })).filter((c) => c.pending > 0)
        .sort((a, b) => b.pending - a.pending).slice(0, 8);
    return `<div class="md-kpis">
        <div class="md-k"><div class="l">Avance de cursos</div><div class="v">${pct(s.progress)}</div><div class="s">${num(s.people)} colaboradores</div></div>
        <div class="md-k"><div class="l">Cursos asignados por persona</div><div class="v">${num(s.courses_per_person, 1)}</div></div>
        <div class="md-k"><div class="l">Horas por persona</div><div class="v">${num(s.hours_per_person, 1)}</div><div class="s">${num(s.man_hours)} horas-hombre</div></div>
        <div class="md-k"><div class="l">Promedio de evaluaciones</div><div class="v">${s.avg_grade ?? '—'}</div></div>
        <div class="md-k"><div class="l">Personas con todo completo</div><div class="v">${num(s.people_all_complete)}</div><div class="s">${num(s.people_with_pending)} con pendientes</div></div>
    </div>
    ${s.people_missing_evaluation ? `<div class="md-alert wn"><b>${num(s.people_missing_evaluation)} personas</b> terminaron un curso al 100 % pero no han presentado la evaluación: cuenta como pendiente.</div>` : ''}
    <h2>Cursos con más pendientes</h2>
    <div class="md-card md-pad">${pending.length ? pending.map((c) => `<div class="md-hb"><button type="button" class="md-btn" data-course="${c.i}" style="text-align:left">${esc(c.name)}</button>${bar(c.complete / c.assigned)}<span class="v">${num(c.pending)}</span></div>`).join('')
        : '<p class="md-empty">Sin pendientes. ¡Excelente!</p>'}
    <p class="md-note">Toca un curso para ver a las personas que lo tienen pendiente.</p></div>`;
}

function cursos() {
    const d = state.data;
    const rows = [...d.courses].sort((a, b) => (b.assigned ? b.complete / b.assigned : 0) - (a.assigned ? a.complete / a.assigned : 0));
    return `<div class="md-card md-scroll"><table class="md-table"><thead><tr><th>Curso</th><th>Avance</th><th class="r">%</th><th class="r">Duración (h)</th><th class="r">Concluidos</th><th class="r">Asignados</th><th class="r">Calificación promedio</th></tr></thead><tbody>
        ${rows.map((c) => { const p = c.assigned ? c.complete / c.assigned : 0; return `<tr><td>${esc(c.name)}<br><small class="md-note">${esc(c.code)}${c.common ? ' · todo el personal' : ''}${c.optional ? ' · opcional' : ''}</small></td><td>${bar(p)}</td><td class="r">${pct(p)}</td><td class="r">${num(c.hours, 1)}</td><td class="r">${num(c.complete)}</td><td class="r">${num(c.assigned)}</td><td class="r">${c.avg_grade ?? '—'}</td></tr>`; }).join('')}
        </tbody></table></div>`;
}

function personas() {
    const d = state.data;
    const field = d.filter.locality === 'Corporativo' && d.filter.area ? 'department' : 'area';
    const groupsList = [...new Set(d.persons.map((p) => p[field] || 'Sin área'))].sort((a, b) => a.localeCompare(b, 'es'));
    state.peoplePage = 1;
    return `<div class="md-filters">
        <input type="search" id="md-q" placeholder="Buscar por nombre o puesto" aria-label="Buscar colaborador">
        <select id="md-fg" aria-label="Área"><option value="">Todas las áreas</option>${groupsList.map((g) => `<option>${esc(g)}</option>`).join('')}</select>
        <select id="md-fs" aria-label="Estado"><option value="">Todos los estados</option><option value="pend">Con pendientes</option><option value="eval">Falta evaluación</option><option value="ok">Todo completo</option><option value="cerca">A 1 o 2 cursos de terminar</option></select>
        <select id="md-fc" aria-label="Curso"><option value="">Todos los cursos</option>${d.courses.map((c, i) => `<option value="${i}">${esc(c.name)}</option>`).join('')}</select>
        <select id="md-fcs" aria-label="Situación en el curso" hidden><option value="pend">Pendientes</option><option value="done">Completaron</option><option value="all">Todas</option></select>
        ${d.internal ? '<button type="button" class="md-btn" id="md-copy">Copiar lista para Excel</button>' : ''}
    </div><div id="md-people"></div>`;
}

const PEOPLE_PER_PAGE = 12;

function renderPeople(e) {
    const d = state.data;
    if (e?.type === 'input' || e?.type === 'change') state.peoplePage = 1;
    const q = (document.getElementById('md-q')?.value || '').toLowerCase();
    const g = document.getElementById('md-fg')?.value || '';
    const fs = document.getElementById('md-fs')?.value || '';
    const fc = document.getElementById('md-fc')?.value ?? '';
    const fcsEl = document.getElementById('md-fcs');
    fcsEl.hidden = fc === '';
    const fcs = fcsEl.value;
    const field = d.filter.locality === 'Corporativo' && d.filter.area ? 'department' : 'area';

    const list = d.persons.filter((p) => {
        const s = personStats(p);
        if (q && !`${p.name} ${p.position}`.toLowerCase().includes(q)) return false;
        if (g && (p[field] || 'Sin área') !== g) return false;
        if (fs === 'pend' && !s.pending) return false;
        if (fs === 'eval' && !s.missing) return false;
        if (fs === 'ok' && s.pending) return false;
        if (fs === 'cerca' && (s.left < 1 || s.left > 2)) return false;
        if (fc !== '') {
            const c = p.courses[fc];
            if (!c) return false;
            if (fcs === 'pend' && c[0] === 'c') return false;
            if (fcs === 'done' && c[0] !== 'c') return false;
        }
        return true;
    });
    state.visiblePeople = list;

    // Paginado de 12 (estándar del sistema): por grupo y, dentro, en el orden de la estructura.
    const groupOf = (p) => p[field] || 'Sin área';
    const totals = {};
    list.forEach((p) => { totals[groupOf(p)] = (totals[groupOf(p)] || 0) + 1; });
    const ordered = list.map((p, i) => ({ p, i })).sort((x, y) => groupOf(x.p).localeCompare(groupOf(y.p), 'es') || x.i - y.i).map((x) => x.p);
    const pages = Math.max(1, Math.ceil(ordered.length / PEOPLE_PER_PAGE));
    state.peoplePage = Math.min(Math.max(1, state.peoplePage || 1), pages);
    const from = (state.peoplePage - 1) * PEOPLE_PER_PAGE;
    const pageItems = ordered.slice(from, from + PEOPLE_PER_PAGE);

    const byGroup = new Map();
    pageItems.forEach((p) => { if (!byGroup.has(groupOf(p))) byGroup.set(groupOf(p), []); byGroup.get(groupOf(p)).push(p); });
    const html = [...byGroup.entries()].map(([name, people]) => `<div class="md-group"><h3>${esc(name)} · ${totals[name]}</h3><div class="md-card">
        ${people.map((p) => { const s = personStats(p); return `<div class="md-person"><button type="button" aria-expanded="false">
            <span><b>${esc(p.name)}</b><small>${esc(p.position)}</small></span>
            <span class="hide-sm">${bar(s.assigned ? s.complete / s.assigned : 0)}</span>
            <span class="hide-sm">${num(s.complete)} de ${num(s.assigned)} cursos</span>
            <span>${s.pending ? (s.missing ? '<span class="md-chip wn">Falta evaluación</span>' : '<span class="md-chip bd">Pendientes</span>') : '<span class="md-chip ok">Completo</span>'}</span>
        </button><div class="detail" hidden>${personDetail(p)}</div></div>`; }).join('')}</div></div>`).join('')
        + (ordered.length ? pager(state.peoplePage, pages, from, pageItems.length, ordered.length) : '');
    document.getElementById('md-people').innerHTML = html || '<p class="md-empty">Nadie coincide con los filtros.</p>';
    document.querySelectorAll('.md-person > button').forEach((b) => b.addEventListener('click', () => {
        const det = b.nextElementSibling;
        det.hidden = !det.hidden;
        b.setAttribute('aria-expanded', String(!det.hidden));
    }));
    document.querySelectorAll('#md-people [data-page]').forEach((b) => b.addEventListener('click', () => {
        state.peoplePage = Number(b.dataset.page);
        renderPeople();
        document.querySelector('.md-filters')?.scrollIntoView({ block: 'start' });
    }));
}

/** Paginador: Anterior · 1 … 4 5 6 … 68 · Siguiente. */
function pager(page, pages, from, shown, total) {
    const nums = [...new Set([1, page - 1, page, page + 1, pages])].filter((n) => n >= 1 && n <= pages).sort((a, b) => a - b);
    let last = 0;
    const links = nums.map((n) => { const gap = n - last > 1 ? '<span class="gap">…</span>' : ''; last = n;
        return `${gap}<button type="button" data-page="${n}" ${n === page ? 'aria-current="page"' : ''} aria-label="Página ${n}">${n}</button>`; }).join('');
    return `<nav class="md-pager" aria-label="Páginas de colaboradores">
        <span class="info">${num(from + 1)}–${num(from + shown)} de ${num(total)} colaboradores</span>
        ${pages > 1 ? `<div class="pages"><button type="button" data-page="${page - 1}" ${page === 1 ? 'disabled' : ''}>Anterior</button>${links}<button type="button" data-page="${page + 1}" ${page === pages ? 'disabled' : ''}>Siguiente</button></div>` : ''}
    </nav>`;
}

function personDetail(p) {
    const d = state.data;
    const items = Object.entries(p.courses).map(([i, c]) => ({ course: d.courses[i], status: c[0], grade: c[1] }));
    const li = (x) => `<li>${esc(x.course.name)}${x.status !== 'c' ? ` <small>(${STATUS[x.status]})</small>` : ''}${x.grade != null ? ` · ${x.grade}` : ''}</li>`;
    const pend = items.filter((x) => x.status !== 'c');
    const done = items.filter((x) => x.status === 'c');
    return `<div><b>Pendientes (${pend.length})</b>${pend.length ? `<ul>${pend.map(li).join('')}</ul>` : '<p>Ninguno.</p>'}</div>
        <div><b>Completos (${done.length})</b>${done.length ? `<ul>${done.map(li).join('')}</ul>` : '<p>Ninguno.</p>'}</div>`;
}

function riesgo() {
    const d = state.data;
    const topics = d.regulatory_topics.map((t) => {
        const idx = d.courses.map((c, i) => (c.topic === t ? i : -1)).filter((i) => i >= 0);
        let assigned = 0; let complete = 0; const people = new Set();
        d.persons.forEach((p, pi) => idx.forEach((i) => {
            const c = p.courses[i];
            if (!c) return;
            assigned++;
            if (c[0] === 'c') complete++; else people.add(pi);
        }));
        return { name: d.topics[t], idx, assigned, complete, people: people.size };
    }).filter((t) => t.assigned > 0);
    const lamp = (v) => (v >= d.ranking_colors.yellow_below ? ['ok', 'En orden'] : v >= d.ranking_colors.red_below ? ['wn', 'Atención'] : ['bd', 'Urgente']);
    const r = d.summary.risk;
    return `<div class="md-kpis">
        <div class="md-k"><div class="l">Personas con curso normativo pendiente</div><div class="v">${num(r.people)}</div></div>
        <div class="md-k"><div class="l">Riesgo STPS mínimo</div><div class="v">${money(r.min)}</div><div class="s">${num(d.uma.min)} UMA por persona</div></div>
        <div class="md-k"><div class="l">Riesgo STPS máximo</div><div class="v">${money(r.max)}</div><div class="s">${num(d.uma.max)} UMA por persona</div></div>
    </div>
    <h2>Semáforo por tema</h2>
    <div class="md-card md-scroll"><table class="md-table"><thead><tr><th>Tema</th><th>Estado</th><th>Avance</th><th class="r">%</th><th class="r">Personas con pendientes</th></tr></thead><tbody>
    ${topics.map((t) => { const v = t.assigned ? t.complete / t.assigned : 0; const [c, l] = lamp(v); return `<tr><td>${esc(t.name)}<br><small class="md-note">${t.idx.map((i) => esc(d.courses[i].name)).join(' · ')}</small></td><td><span class="md-chip ${c}">${l}</span></td><td>${bar(v)}</td><td class="r">${pct(v)}</td><td class="r">${num(t.people)}</td></tr>`; }).join('')}
    </tbody></table></div>
    <p class="md-note">Riesgo STPS: de ${num(d.uma.min)} a ${num(d.uma.max)} UMA por persona con al menos un curso normativo pendiente (UMA diaria ${money(d.uma.daily)}). Los temas de negocio y competencias son internos y no generan multa.</p>`;
}

function groups(field) {
    const d = state.data;
    const map = {};
    d.persons.forEach((p) => {
        const key = p[field] || 'Sin área';
        const g = (map[key] ||= { name: key, people: 0, assigned: 0, complete: 0, commonA: 0, commonC: 0, pending: 0, missing: 0, allDone: 0, hours: 0, grades: [] });
        const s = personStats(p);
        g.people++; g.assigned += s.assigned; g.complete += s.complete; g.hours += p.hours;
        if (s.pending) g.pending++; else g.allDone++;
        if (s.missing) g.missing++;
        Object.entries(p.courses).forEach(([i, c]) => {
            const course = d.courses[i];
            if (course.common) { g.commonA++; if (c[0] === 'c') g.commonC++; }
            if (c[0] === 'c' && c[1] != null) g.grades.push(c[1]);
        });
    });
    const sortKey = state.sort[field] || 'pct';
    const rows = Object.values(map).map((g) => ({ ...g, pct: g.commonA ? g.commonC / g.commonA : 0, avg: g.grades.length ? g.grades.reduce((a, b) => a + b, 0) / g.grades.length : null }))
        .sort((a, b) => (sortKey === 'name' ? a.name.localeCompare(b.name, 'es') : (b[sortKey] ?? -1) - (a[sortKey] ?? -1)));
    const clickable = d.internal && field !== 'department';
    const th = (k, label, r = true) => `<th class="${r ? 'r' : ''}"><button type="button" data-sort="${k}" data-field="${field}">${label}</button></th>`;
    return `<div class="md-card md-scroll"><table class="md-table"><thead><tr>${th('name', 'Nombre', false)}${th('people', 'Colaboradores')}<th>Avance</th>${th('pct', '%')}${th('pending', 'Con pendientes')}${th('missing', 'Falta evaluación')}${th('allDone', 'Todo completo')}<th class="r">Cursos por persona</th><th class="r">Horas por persona</th>${d.internal ? th('avg', 'Calificación') : ''}</tr></thead><tbody>
    ${rows.map((g) => `<tr class="${clickable ? 'click' : ''}" data-go="${esc(g.name)}" data-go-field="${field}"><td>${esc(g.name)}</td><td class="r">${num(g.people)}</td><td>${bar(g.pct)}</td><td class="r">${pct(g.pct)}</td><td class="r">${num(g.pending)}</td><td class="r">${num(g.missing)}</td><td class="r">${num(g.allDone)}</td><td class="r">${num(g.assigned / g.people, 1)}</td><td class="r">${num(g.hours / g.people, 1)}</td>${d.internal ? `<td class="r">${g.avg == null ? '—' : num(g.avg, 1)}</td>` : ''}</tr>`).join('')}
    </tbody></table></div><p class="md-note">Toca un encabezado para ordenar.${clickable ? ' Toca una fila para filtrar.' : ''}</p>`;
}

/* ---------- Pestañas del maestro (DM-07) ---------- */

/** Abre Colaboradores con filtros ya puestos: {q, estado, curso}. */
function goPeople(filter) {
    withBusy(() => {
        state.peopleFilter = filter;
        state.tab = 'personas';
        renderTabs(); renderPanel();
    });
}

const tone = (v) => { const c = state.data.ranking_colors; return v == null ? '' : v < c.red_below ? 'bd' : v < c.yellow_below ? 'wn' : 'ok'; };
const attr = (v) => esc(JSON.stringify(v));

/** Agrupa personas con una llave y calcula avance (sobre todos sus cursos), pendientes y horas. */
function stats(list) {
    const s = { people: list.length, assigned: 0, complete: 0, pending: 0, hours: 0, done: 0 };
    list.forEach((p) => {
        const ps = personStats(p);
        s.assigned += ps.assigned; s.complete += ps.complete;
        if (ps.pending) s.pending++;
        s.hours += p.hours;
        Object.values(p.courses).forEach((c) => { if (c[0] === 'c') s.done++; });
    });
    s.pct = s.assigned ? s.complete / s.assigned : null;
    return s;
}
function groupBy(keyFn) {
    const map = new Map();
    state.data.persons.forEach((p) => { const k = keyFn(p); if (!map.has(k)) map.set(k, []); map.get(k).push(p); });
    return [...map.entries()].map(([key, list]) => ({ key, list, s: stats(list) }));
}
/** Sin localidad elegida: centros o áreas de todas las localidades. Con localidad: sus áreas (o departamentos). */
function scopeKey() {
    const d = state.data;
    if (!d.filter.locality) return (p) => `${p.locality}\u0001${p.area || 'Sin área'}`;
    const f = groupField();
    return (p) => p[f] || (f === 'department' ? 'Sin departamento' : 'Sin área');
}
function scopeLabel(key) {
    const [a, b] = key.split('\u0001');
    return b === undefined ? esc(a) : `${esc(b)} <small>${esc(a)}</small>`;
}
function scopeAttr(key) {
    const d = state.data;
    const [a, b] = key.split('\u0001');
    if (b !== undefined) return `data-scope="${attr([a, b])}"`;
    return groupField() === 'department' ? '' : `data-scope="${attr([d.filter.locality, a])}"`;
}
const prow = (g) => `<div class="md-prow ${scopeAttr(g.key) ? 'click' : ''}" ${scopeAttr(g.key)} ${scopeAttr(g.key) ? 'role="button" tabindex="0"' : ''}>
    <span><b>${scopeLabel(g.key)}</b><small>${num(g.s.people)} personas · ${num(g.s.pending)} con pendientes</small></span>${bar(g.s.pct ?? 0)}<b class="v">${pct(g.s.pct ?? 0)}</b></div>`;

function prioridades() {
    const d = state.data;
    const c = d.ranking_colors;
    const gs = groupBy(scopeKey()).filter((g) => g.s.assigned && g.s.people >= 5);
    const low = [...gs].sort((a, b) => a.s.pct - b.s.pct).slice(0, 10);
    const best = [...gs].sort((a, b) => b.s.pct - a.s.pct).slice(0, 10);
    const red = gs.filter((g) => g.s.pct < c.red_below).length;
    const yellow = gs.filter((g) => g.s.pct >= c.red_below && g.s.pct < c.yellow_below).length;
    const near = d.persons.filter((p) => { const l = personStats(p).left; return l >= 1 && l <= 2; }).length;
    const levels = Object.entries(d.levels).map(([n, label]) => ({ label, s: stats(d.persons.filter((p) => p.level === Number(n))) }));
    const noLevel = d.persons.filter((p) => p.level == null).length;
    const positions = groupBy((p) => p.position || 'Sin puesto').filter((g) => g.s.assigned && g.s.people >= 8).sort((a, b) => a.s.pct - b.s.pct).slice(0, 10);
    const yp = Math.round(c.yellow_below * 100); const rp = Math.round(c.red_below * 100);
    const what = d.filter.locality ? (groupField() === 'department' ? 'departamentos' : 'áreas o centros') : 'áreas o centros de todas las localidades';

    return `<p class="md-lead">¿Dónde conviene apoyar primero? Toca una barra para abrir esa localidad o área.</p>
    <div class="md-kpis">
        <div class="md-k"><div class="l">${esc(what.charAt(0).toUpperCase() + what.slice(1))} en rojo</div><div class="v">${num(red)}</div><div class="s">menos de ${rp} %</div></div>
        <div class="md-k"><div class="l">En amarillo</div><div class="v">${num(yellow)}</div><div class="s">de ${rp} a ${yp - 1} %</div></div>
        <button type="button" class="md-k click" data-people="${attr({ estado: 'cerca' })}"><div class="l">Personas a 1 o 2 cursos de terminar</div><div class="v">${num(near)}</div><div class="s">toca para ver la lista</div></button>
        <button type="button" class="md-k click" data-people="${attr({ estado: 'eval' })}"><div class="l">Con falta de evaluación</div><div class="v">${num(d.summary.people_missing_evaluation)}</div><div class="s">se resuelve rápido</div></button>
    </div>
    <div class="md-grid2 eq">
        <div class="md-card md-pad"><h3>Necesitan más apoyo</h3><p class="md-note top">Las 10 con menor avance (mínimo 5 personas).</p>${low.map(prow).join('') || '<p class="md-empty">Sin datos.</p>'}</div>
        <div class="md-card md-pad"><h3>Necesitan menos apoyo</h3><p class="md-note top">Las 10 con mejor avance.</p>${best.map(prow).join('') || '<p class="md-empty">Sin datos.</p>'}</div>
    </div>
    <div class="md-card md-pad"><h3>Puestos con menor avance</h3><p class="md-note top">Puestos con 8 o más personas. Toca uno para ver a quiénes.</p>
        <div class="md-prows-2">${positions.map((g) => `<div class="md-prow click" role="button" tabindex="0" data-people="${attr({ q: g.key })}"><span><b>${esc(g.key)}</b><small>${num(g.s.people)} personas · ${num(g.s.pending)} con pendientes</small></span>${bar(g.s.pct ?? 0)}<b class="v">${pct(g.s.pct ?? 0)}</b></div>`).join('') || '<p class="md-empty">Sin datos.</p>'}</div></div>
    <div class="md-card md-pad"><h3>Por nivel en la estructura</h3>
        <div class="md-levels">${levels.filter((x) => x.s.people).map((x) => `<div class="lv"><span class="l">${esc(x.label)}</span><b class="v">${pct(x.s.pct ?? 0)}</b>${bar(x.s.pct ?? 0)}<small>${num(x.s.people)} personas · ${num(x.s.pending)} con pendientes</small></div>`).join('')}</div>
        ${noLevel ? `<p class="md-note">${num(noLevel)} personas sin nivel: su puesto no está en el archivo de prioridad por puesto de Capacitación.</p>` : ''}</div>
    ${heatmap()}`;
}

function heatmap() {
    const d = state.data;
    const yp = Math.round(d.ranking_colors.yellow_below * 100); const rp = Math.round(d.ranking_colors.red_below * 100);
    const key = d.filter.locality ? scopeKey() : (p) => p.locality;
    const cols = d.courses.map((c, i) => ({ ...c, i })).filter((c) => c.common && c.assigned);
    if (!cols.length) return '';
    const rows = groupBy(key).filter((g) => g.s.people >= 5).map((g) => {
        const cells = cols.map((c) => {
            let a = 0; let k = 0;
            g.list.forEach((p) => { const x = p.courses[c.i]; if (x) { a++; if (x[0] === 'c') k++; } });
            return a ? k / a : null;
        });
        const vals = cells.filter((v) => v != null);
        return { ...g, cells, avg: vals.length ? vals.reduce((x, y) => x + y, 0) / vals.length : 1 };
    }).sort((a, b) => a.avg - b.avg);
    const rowName = d.filter.locality ? (groupField() === 'department' ? 'un departamento' : 'un área o centro') : 'una localidad';
    return `<h2>Mapa de calor por curso</h2>
    <p class="md-note"><b>Cómo leerlo:</b> cada fila es ${rowName} y cada columna un curso que comparten todas las localidades. El número es el % de personas que ya lo completaron (100 % y evaluación). Verde = ${yp} % o más, amarillo = menos de ${yp} %, rojo = menos de ${rp} %. Vacío = no está asignado ahí. Arriba quedan las filas que más apoyo necesitan.</p>
    <div class="md-card md-scroll md-heat-wrap"><table class="md-table md-heat"><thead><tr><th>Nombre</th>${cols.map((c) => `<th class="rot"><span>${esc(c.name)}</span></th>`).join('')}</tr></thead><tbody>
    ${rows.map((g) => `<tr><td>${d.filter.locality ? scopeLabel(g.key) : esc(g.key)}</td>${g.cells.map((v, k) => (v == null ? '<td></td>'
        : `<td class="h ${tone(v)}" data-tip="${esc(cols[k].name)} · ${pct(v)}">${Math.round(v * 100)}</td>`)).join('')}</tr>`).join('')}
    </tbody></table></div>
    <p class="md-note md-only-sm">Desliza la tabla a los lados para ver todos los cursos.</p>`;
}

function calificaciones() {
    const d = state.data;
    const cut = state.cut ?? d.passing.default;
    const gradeStats = (list, only = null) => {
        const g = { n: 0, sum: 0, low: 0, min: null, bins: [0, 0, 0, 0, 0], lowPeople: 0 };
        list.forEach((p) => {
            let lowHere = false;
            Object.entries(p.courses).forEach(([i, c]) => {
                if (c[1] == null || (only !== null && Number(i) !== only)) return;
                const v = Number(c[1]);
                g.n++; g.sum += v; g.min = g.min == null ? v : Math.min(g.min, v);
                if (v < cut) { g.low++; lowHere = true; }
                g.bins[v < 60 ? 0 : v < 70 ? 1 : v < 80 ? 2 : v < 90 ? 3 : 4]++;
            });
            if (lowHere) g.lowPeople++;
        });
        g.avg = g.n ? g.sum / g.n : null;
        g.pl = g.n ? g.low / g.n : 0;
        return g;
    };
    const G = gradeStats(d.persons);
    const labels = ['Menos de 60', '60 a 69', '70 a 79', '80 a 89', '90 o más'];
    const lowBins = cut >= 90 ? 3 : cut >= 80 ? 2 : cut >= 70 ? 1 : 0;
    const max = Math.max(...G.bins, 1);
    const groupsLow = groupBy(d.filter.locality ? scopeKey() : (p) => p.locality).map((g) => ({ ...g, g: gradeStats(g.list) }))
        .filter((x) => x.g.n >= 10).sort((a, b) => b.g.pl - a.g.pl).slice(0, 10);
    const coursesLow = d.courses.map((c, i) => ({ c, i, g: gradeStats(d.persons, i) })).filter((x) => x.g.n >= 5 && x.g.low)
        .sort((a, b) => b.g.pl - a.g.pl).slice(0, 10);
    const lowRow = (name, g, extra = '') => `<div class="md-prow ${extra ? 'click' : ''}" ${extra}><span><b>${name}</b><small>${num(g.low)} de ${num(g.n)} evaluaciones bajo ${cut} · promedio ${num(g.avg, 1)}</small></span><div class="md-bar bd"><i style="width:${Math.round(g.pl * 100)}%"></i></div><b class="v">${pct(g.pl)}</b></div>`;

    return `<div class="md-cutbar"><label>Calificación mínima para aprobar
        <select id="md-cut">${d.passing.options.map((v) => `<option value="${v}" ${v === cut ? 'selected' : ''}>${v}${v === d.passing.default ? ' (oficial)' : ''}</option>`).join('')}</select></label>
        <span>La plataforma da el curso por completo sin importar la calificación; este mínimo es solo para analizar.</span></div>
    <div class="md-kpis">
        <div class="md-k"><div class="l">Promedio de evaluaciones</div><div class="v">${G.avg == null ? '—' : num(G.avg, 1)}</div><div class="s">${num(G.n)} evaluaciones</div></div>
        <div class="md-k"><div class="l">Evaluaciones bajo ${cut}</div><div class="v">${pct(G.pl)}</div><div class="s">${num(G.low)} de ${num(G.n)}</div></div>
        <div class="md-k"><div class="l">Personas con alguna evaluación bajo ${cut}</div><div class="v">${num(G.lowPeople)}</div><div class="s">de ${num(d.persons.length)} colaboradores</div></div>
        <div class="md-k"><div class="l">Calificación más baja</div><div class="v">${G.min ?? '—'}</div><div class="s">entre todas las evaluaciones</div></div>
    </div>
    <div class="md-card md-pad"><h3>Cómo se reparten las calificaciones</h3>
        <div class="md-dist">${G.bins.map((b, k) => `<div class="d ${k <= lowBins ? 'bd' : ''}"><span class="n">${num(b)}</span><i style="height:${Math.max(3, (b / max) * 100)}%"></i><span class="l">${labels[k]}</span></div>`).join('')}</div>
        <p class="md-note">Rojo = por debajo del mínimo elegido.</p></div>
    <div class="md-grid2 eq">
        <div class="md-card md-pad"><h3>${d.filter.locality ? 'Áreas' : 'Localidades'} donde más se reprueba</h3><p class="md-note top">Con 10 evaluaciones o más.</p>
            ${groupsLow.map((x) => lowRow(d.filter.locality ? scopeLabel(x.key) : esc(x.key), x.g, d.filter.locality ? '' : `data-scope="${attr([x.key, ''])}" role="button" tabindex="0"`)).join('') || '<p class="md-empty">Sin datos.</p>'}</div>
        <div class="md-card md-pad"><h3>Cursos donde más se reprueba</h3><p class="md-note top">Toca un curso para ver a las personas.</p>
            ${coursesLow.map((x) => lowRow(esc(x.c.name), x.g, `data-course="${x.i}" role="button" tabindex="0"`)).join('') || `<p class="md-empty">Nadie está bajo ${cut}.</p>`}</div>
    </div>
    <p class="md-note">Algunas evaluaciones vienen de la plataforma con más de 100.</p>`;
}

function ritmo() {
    const d = state.data;
    const MN = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    const act = (d.activity || []).filter((m) => m.month.startsWith(d.corte.slice(0, 4)));
    const months = Number(d.corte.slice(5, 7));
    const series = Array.from({ length: months }, (_, k) => {
        const key = `${d.corte.slice(0, 4)}-${String(k + 1).padStart(2, '0')}`;
        return { label: MN[k], v: act.find((m) => m.month === key)?.total ?? 0 };
    });
    const max = Math.max(...series.map((x) => x.v), 1);
    let acc = 0;
    const total = series.reduce((a, x) => a + x.v, 0);
    const load = groupBy(d.filter.locality ? scopeKey() : (p) => p.locality).filter((g) => g.s.people)
        .map((g) => ({ ...g, cpp: g.s.done / g.s.people, hpp: g.s.hours / g.s.people })).sort((a, b) => b.hpp - a.hpp);
    const maxH = Math.max(...load.map((g) => g.hpp), 1);

    return `<p class="md-lead">Cursos completados cada mes (100 % y evaluación) y carga de capacitación por persona.</p>
    <div class="md-kpis">
        <div class="md-k"><div class="l">Cursos completados en ${d.corte.slice(0, 4)}</div><div class="v">${num(total)}</div><div class="s">promedio ${num(total / months, 0)} al mes</div></div>
        <div class="md-k"><div class="l">Horas por persona</div><div class="v">${num(d.summary.hours_per_person, 1)}</div><div class="s">${num(d.summary.hours_per_person / months, 1)} al mes</div></div>
        <div class="md-k"><div class="l">Horas-hombre</div><div class="v">${num(d.summary.man_hours)}</div><div class="s">${num(d.summary.people)} colaboradores</div></div>
    </div>
    <div class="md-card md-pad"><h3>Cursos completados por mes · ${esc(d.filter.locality || 'MERA')}</h3>
        <div class="md-months">${series.map((x) => { acc += x.v; return `<div class="m" title="${x.label}: ${num(x.v)} completados · acumulado ${num(acc)}"><span class="n">${num(x.v)}</span><i style="height:${Math.max(2, (x.v / max) * 100)}%"></i><span class="l">${x.label}</span></div>`; }).join('')}</div>
        <p class="md-note">Según la fecha de completado que registra la plataforma.${d.filter.area ? ' La gráfica es de toda la localidad.' : ''}</p></div>
    <h2>Carga por persona</h2>
    <div class="md-card md-scroll"><table class="md-table"><thead><tr><th>${d.filter.locality ? 'Área o centro' : 'Localidad'}</th><th class="r">Colaboradores</th><th class="r">Cursos completos por persona</th><th>Horas por persona</th><th class="r">Horas</th><th class="r">Horas al mes</th></tr></thead><tbody>
    ${load.map((g) => `<tr><td>${d.filter.locality ? scopeLabel(g.key) : esc(g.key)}</td><td class="r">${num(g.s.people)}</td><td class="r">${num(g.cpp, 1)}</td><td><div class="md-bar"><i style="width:${(g.hpp / maxH) * 100}%"></i></div></td><td class="r">${num(g.hpp, 1)}</td><td class="r">${num(g.hpp / months, 1)}</td></tr>`).join('')}
    </tbody></table></div>
    <p class="md-note">Horas = duración registrada de cada curso terminado (el reporte la redondea a horas enteras). Promedio al mes sobre ${months} meses (enero a ${MN[months - 1]}).</p>`;
}

function bindPanel(panel) {
    panel.querySelectorAll('table.md-table:not(.md-heat)').forEach((t) => {
        const labels = [...t.querySelectorAll('thead th')].map((th) => th.textContent.replace(/[↑↓]/g, '').trim());
        if (labels[0] === '#') t.classList.add('has-rank');
        t.querySelectorAll('tbody tr').forEach((tr) => {
            [...tr.children].forEach((td, i) => { td.dataset.label = labels[i] || ''; });
            if (labels[0] === '#' && tr.children[1]) tr.children[1].dataset.rank = tr.children[0].textContent.trim();
        });
    });
    panel.querySelectorAll('[data-sort]').forEach((b) => b.addEventListener('click', () => withBusy(() => { state.sort[b.dataset.field] = b.dataset.sort; renderPanel(); })));
    panel.querySelectorAll('tr.click[data-go]').forEach((tr) => tr.addEventListener('click', () => {
        if (busy) return;
        if (tr.dataset.goField === 'locality') { state.params.localidad = tr.dataset.go; state.params.area = ''; } else { state.params.area = tr.dataset.go; }
        state.areas = null;
        load();
    }));
    panel.querySelectorAll('[data-course]').forEach((b) => b.addEventListener('click', () => goPeople({ curso: b.dataset.course })));
    // Filas con role=button: también con Enter o espacio.
    panel.querySelectorAll('[role=button]').forEach((el) => el.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.click(); }
    }));
    panel.querySelectorAll('[data-people]').forEach((b) => b.addEventListener('click', () => goPeople(JSON.parse(b.dataset.people))));
    panel.querySelectorAll('[data-scope]').forEach((b) => b.addEventListener('click', () => {
        if (busy) return;
        const [loc, area] = JSON.parse(b.dataset.scope);
        if (loc) state.params.localidad = loc;
        state.params.area = area || '';
        state.areas = null;
        load();
    }));
    document.getElementById('md-cut')?.addEventListener('change', (e) => { const v = Number(e.target.value); withBusy(() => { state.cut = v; renderPanel(); }); });
    if (state.tab === 'personas') {
        ['md-q', 'md-fg', 'md-fs', 'md-fc', 'md-fcs'].forEach((id) => document.getElementById(id)?.addEventListener('input', renderPeople));
        document.getElementById('md-copy')?.addEventListener('click', copyPeople);
        if (state.peopleFilter) {
            const f = state.peopleFilter; state.peopleFilter = null;
            if (f.q) document.getElementById('md-q').value = f.q;
            if (f.estado) document.getElementById('md-fs').value = f.estado;
            if (f.curso != null) document.getElementById('md-fc').value = f.curso;
        }
        renderPeople();
    }
}

async function copyPeople() {
    const d = state.data;
    const header = ['Nombre', 'Puesto', 'Localidad', 'Área', 'Cursos completos', 'Cursos asignados', 'Pendientes'];
    const rows = (state.visiblePeople || []).map((p) => {
        const s = personStats(p);
        const pend = Object.entries(p.courses).filter(([, c]) => c[0] !== 'c').map(([i]) => d.courses[i].name).join(', ');
        return [p.name, p.position, p.locality, p.area, s.complete, s.assigned, pend];
    });
    await navigator.clipboard.writeText([header, ...rows].map((r) => r.join('\t')).join('\n'));
    const b = document.getElementById('md-copy');
    b.textContent = `Copiadas ${rows.length} filas`;
    setTimeout(() => { b.textContent = 'Copiar lista para Excel'; }, 2000);
}

if (app && app.dataset.url) load();
