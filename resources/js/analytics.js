/* ============================================================
   TUCASA CMS – Dashboard analytics
   Chart.js powered, filter-aware, theme-aware.
   ============================================================ */
import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    Filler,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(
    LineController, LineElement, PointElement, LinearScale, CategoryScale,
    BarController, BarElement, DoughnutController, ArcElement, Filler, Tooltip, Legend
);

const numberFmt = new Intl.NumberFormat();

const SERIES = ['#3eade9', '#7b4a98', '#e53a3b', '#1f9d55', '#b7791f', '#0e7490'];
const TYPE_COLORS = { event: '#7b4a98', news: '#3eade9', article: '#e53a3b', blog: '#1f9d55' };
const STATUS_COLORS = ['#1f9d55', '#b7791f'];
const MESSAGE_COLORS = ['#3eade9', '#e53a3b'];

const INSIGHT_ICONS = {
    peak: '<path d="M4 19h16M7 19V9l5-4 5 4v10"/>',
    category: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    inbox: '<path d="M3 13l3-8h12l3 8v6H3zM3 13h5l1 3h6l1-3h5"/>',
    empty: '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>',
};

export function initAnalytics(deps) {
    const root = document.getElementById('analytics');
    if (!root) return;

    const toast = (deps && deps.toast) || function () {};
    const reduce = (deps && deps.reduceMotion) || function () {
        return matchMedia('(prefers-reduced-motion: reduce)').matches;
    };

    const el = (id) => document.getElementById(id);
    const endpoint = root.dataset.endpoint;
    const exportUrl = root.dataset.export;
    const charts = {};

    const state = {
        preset: (el('an-preset') || {}).value || '30d',
        type: (el('an-type') || {}).value || 'all',
        status: (el('an-status') || {}).value || 'all',
        from: (el('an-from') || {}).value || '',
        to: (el('an-to') || {}).value || '',
        compare: el('an-compare') ? el('an-compare').checked : true,
        granularity: '',
        chart: 'line',
        data: null,
    };

    let tableSort = { key: 'total', dir: 'desc' };
    let lastFetched = 0;

    /* ---------- theme helpers ---------- */
    function theme() {
        const cs = getComputedStyle(document.documentElement);
        const v = (n, fb) => (cs.getPropertyValue(n) || '').trim() || fb;
        return {
            ink: v('--ink', '#1f1730'),
            muted: v('--muted', '#5b5368'),
            line: v('--line', '#e4dfeb'),
            surface: v('--surface', '#ffffff'),
            bg: v('--bg', '#f7f9fc'),
        };
    }

    function baseScales(extra) {
        const t = theme();
        return Object.assign({
            x: {
                grid: { display: false },
                border: { color: t.line },
                ticks: { color: t.muted, maxRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { size: 11 } },
            },
            y: {
                beginAtZero: true,
                grid: { color: t.line, drawTicks: false },
                border: { display: false },
                ticks: { color: t.muted, precision: 0, font: { size: 11 } },
            },
        }, extra || {});
    }

    function baseOptions(extra) {
        const t = theme();
        return Object.assign({
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            animation: reduce() ? false : { duration: 550, easing: 'easeOutQuart' },
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: { color: t.ink, usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 14, font: { size: 12 } },
                },
                tooltip: {
                    backgroundColor: t.ink,
                    titleColor: t.surface,
                    bodyColor: t.surface,
                    padding: 10,
                    cornerRadius: 10,
                    displayColors: true,
                    boxPadding: 4,
                },
            },
        }, extra || {});
    }

    /* ---------- chart lifecycle ---------- */
    function draw(id, config) {
        const canvas = el(id);
        if (!canvas) return null;
        const prev = charts[id];
        if (prev && prev.config.type === config.type) {
            // Reuse the instance so updates transition smoothly instead of remounting.
            prev.data = config.data;
            prev.options = config.options;
            prev.update();
            return prev;
        }
        if (prev) prev.destroy();
        charts[id] = new Chart(canvas, config);
        return charts[id];
    }

    function setState(canvasId, message) {
        const canvas = el(canvasId);
        if (!canvas) return;
        const wrap = canvas.closest('.an-canvas');
        if (!wrap) return;
        const st = wrap.querySelector('.an-state');
        if (st) {
            st.textContent = message || '';
            st.hidden = !message;
        }
        wrap.classList.toggle('is-empty', !!message);
    }

    /* ---------- KPI cards ---------- */
    function sparkline(values) {
        if (!values || values.length < 2 || Math.max.apply(null, values) === 0) return '';
        const w = 84;
        const h = 28;
        const max = Math.max.apply(null, values);
        const step = w / (values.length - 1);
        const points = values.map((val, i) => {
            const x = (i * step).toFixed(1);
            const y = (h - 3 - (val / max) * (h - 8)).toFixed(1);
            return x + ',' + y;
        });
        const area = '0,' + h + ' ' + points.join(' ') + ' ' + w + ',' + h;
        return '<svg class="kpi-spark" viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none" aria-hidden="true">' +
            '<polygon points="' + area + '" fill="color-mix(in srgb, var(--blue) 16%, transparent)"/>' +
            '<polyline points="' + points.join(' ') + '" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>' +
            '</svg>';
    }

    function deltaHtml(kpi) {
        // Current-state metrics (no previous period at all) get a neutral dash.
        if (kpi.prev === null) {
            return '<span class="kpi-delta flat" title="Current state, not a period total">—</span>';
        }
        if (kpi.change === null) {
            return '<span class="kpi-delta flat" title="No comparable previous data">' +
                '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>New</span>';
        }
        const up = kpi.change > 0;
        const down = kpi.change < 0;
        const cls = up ? 'up' : down ? 'down' : 'flat';
        const arrow = up
            ? '<path d="M12 19V5M6 11l6-6 6 6"/>'
            : down
                ? '<path d="M12 5v14M6 13l6 6 6-6"/>'
                : '<path d="M5 12h14"/>';
        const sign = up ? '+' : '';
        return '<span class="kpi-delta ' + cls + '" title="Change vs previous period">' +
            '<svg viewBox="0 0 24 24" aria-hidden="true">' + arrow + '</svg>' +
            sign + kpi.change + '%</span>';
    }

    function animateNumber(node, to) {
        if (reduce() || !node) {
            if (node) node.textContent = numberFmt.format(to);
            return;
        }
        const from = 0;
        const dur = 620;
        let t0 = null;
        function frame(ts) {
            if (t0 === null) t0 = ts;
            const p = Math.min(1, (ts - t0) / dur);
            const eased = 1 - Math.pow(1 - p, 3);
            node.textContent = numberFmt.format(Math.round(from + (to - from) * eased));
            if (p < 1) requestAnimationFrame(frame);
            else node.textContent = numberFmt.format(to);
        }
        requestAnimationFrame(frame);
    }

    function renderKpis(data) {
        const host = el('an-kpis');
        if (!host) return;
        host.setAttribute('aria-busy', 'false');
        host.innerHTML = data.kpis.map((kpi) => {
            const prev = kpi.prev == null ? '—' : numberFmt.format(kpi.prev);
            return '<article class="kpi" data-kpi="' + kpi.key + '">' +
                '<div class="kpi-head">' +
                '<span class="kpi-label">' + esc(kpi.label) + '</span>' + deltaHtml(kpi) +
                '</div>' +
                '<div class="kpi-mid">' +
                '<b class="kpi-val">0</b>' + sparkline(kpi.spark) +
                '</div>' +
                '<div class="kpi-foot"><span class="kpi-prev">' + prev + ' previous</span>' +
                '<span class="kpi-ctx">' + esc(kpi.context) + '</span></div>' +
                '</article>';
        }).join('');

        host.querySelectorAll('.kpi').forEach((card, i) => {
            const kpi = data.kpis[i];
            animateNumber(card.querySelector('.kpi-val'), kpi.value);
        });

        const summary = el('an-summary');
        if (summary) {
            summary.textContent = data.kpis.map((k) => k.label + ': ' + numberFmt.format(k.value)).join('. ');
        }
    }

    /* ---------- charts ---------- */
    function drawTrend(data) {
        const trend = data.trend;
        const totals = trend.datasets.reduce((acc, ds) => acc.concat(ds.data), []);
        if (!totals.some((v) => v > 0)) {
            setState('an-trend', data.has_data ? 'No trend data for this period.' : 'No activity recorded in this period.');
            return;
        }
        setState('an-trend', '');

        const sets = trend.datasets.map((ds, i) => {
            const color = SERIES[i % SERIES.length];
            const base = {
                label: ds.label,
                data: ds.data,
                borderColor: color,
                backgroundColor: state.chart === 'bar' ? color : hexA(color, 0.18),
                pointBackgroundColor: color,
                pointRadius: state.chart === 'bar' ? 0 : 2.5,
                pointHoverRadius: 4,
                borderWidth: 2,
                tension: 0.35,
            };
            if (state.chart === 'area') {
                base.fill = true;
            } else if (state.chart === 'line') {
                base.fill = false;
            }
            return base;
        });

        draw('an-trend', {
            type: state.chart === 'bar' ? 'bar' : 'line',
            data: {
                labels: trend.labels,
                datasets: state.chart === 'bar'
                    ? sets.map((s) => ({ label: s.label, data: s.data, backgroundColor: s.borderColor, borderRadius: 5, maxBarThickness: 26 }))
                    : sets,
            },
            options: baseOptions({
                scales: baseScales(),
                plugins: {
                    legend: {
                        display: true, position: 'bottom',
                        labels: { color: theme().ink, usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 14, font: { size: 12 } },
                    },
                    tooltip: baseOptions().plugins.tooltip,
                },
            }),
        });
    }

    function drawDonut(id, dist, colors, clickKey) {
        const total = dist.data.reduce((a, b) => a + b, 0);
        if (!total) {
            setState(id, 'No data in this period.');
            return;
        }
        setState(id, '');
        const chart = draw(id, {
            type: 'doughnut',
            data: {
                labels: dist.labels,
                datasets: [{
                    data: dist.data,
                    backgroundColor: colors,
                    borderColor: theme().surface,
                    borderWidth: 2,
                    hoverOffset: 6,
                }],
            },
            options: baseOptions({
                cutout: '62%',
                onHover: (evt, items) => {
                    const c = evt.native && evt.native.target;
                    if (c) c.style.cursor = items.length && clickKey ? 'pointer' : 'default';
                },
                onClick: (evt, items, chart) => {
                    if (!clickKey || !items.length || !chart) return;
                    const idx = items[0].index;
                    const key = dist.keys[idx];
                    if (key) applyDrilldown(clickKey, key);
                },
                plugins: {
                    legend: {
                        display: true, position: 'bottom',
                        labels: { color: theme().ink, usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 14, font: { size: 12 } },
                    },
                    tooltip: Object.assign(baseOptions().plugins.tooltip, {
                        callbacks: {
                            label: (ctx) => {
                                const v = ctx.parsed;
                                const pct = total ? Math.round((v / total) * 100) : 0;
                                return ' ' + ctx.label + ': ' + numberFmt.format(v) + ' (' + pct + '%)';
                            },
                        },
                    }),
                },
            }),
        });
        return chart;
    }

    function drawMedia(data) {
        const dist = data.distributions.media;
        if (!dist.data.length) {
            setState('an-dist-media', 'No files uploaded in this period.');
            return;
        }
        setState('an-dist-media', '');
        draw('an-dist-media', {
            type: 'bar',
            data: {
                labels: dist.labels,
                datasets: [{
                    label: 'Files',
                    data: dist.data,
                    backgroundColor: SERIES.slice(0, dist.data.length),
                    borderRadius: 6,
                    maxBarThickness: 22,
                }],
            },
            options: baseOptions({
                indexAxis: 'y',
                scales: baseScales({
                    x: { beginAtZero: true, grid: { color: theme().line, drawTicks: false }, border: { display: false }, ticks: { color: theme().muted, precision: 0, font: { size: 11 } } },
                    y: { grid: { display: false }, border: { color: theme().line }, ticks: { color: theme().muted, font: { size: 11 } } },
                }),
                plugins: {
                    legend: { display: false },
                    tooltip: baseOptions().plugins.tooltip,
                },
            }),
        });
    }

    function drawCompare(data) {
        const cmp = data.comparison;
        const hasAny = cmp.current.some((v) => v > 0) || cmp.previous.some((v) => v > 0);
        if (!hasAny) {
            setState('an-compare', 'No content to compare in this period.');
            return;
        }
        setState('an-compare', '');
        draw('an-compare', {
            type: 'bar',
            data: {
                labels: cmp.labels,
                datasets: [
                    { label: 'This period', data: cmp.current, backgroundColor: '#3eade9', borderRadius: 6, maxBarThickness: 28 },
                    { label: 'Previous', data: cmp.previous, backgroundColor: hexA('#7b4a98', 0.55), borderRadius: 6, maxBarThickness: 28 },
                ],
            },
            options: baseOptions({ scales: baseScales() }),
        });
    }

    function drawCharts(data) {
        drawTrend(data);
        drawDonut('an-dist-type', data.distributions.type, data.distributions.type.keys.map((k) => TYPE_COLORS[k] || '#7b4a98'), 'type');
        drawDonut('an-dist-status', data.distributions.status, STATUS_COLORS, 'status');
        drawDonut('an-dist-messages', data.distributions.messages, MESSAGE_COLORS, null);
        drawMedia(data);
        drawCompare(data);
    }

    /* ---------- insights + table ---------- */
    function renderInsights(data) {
        const host = el('an-insights');
        if (!host) return;
        host.innerHTML = data.insights.map((item) => {
            const icon = INSIGHT_ICONS[item.icon] || INSIGHT_ICONS.empty;
            return '<li class="an-insight">' +
                '<span class="an-insight-ic" aria-hidden="true"><svg viewBox="0 0 24 24">' + icon + '</svg></span>' +
                '<div><b>' + esc(item.title) + '</b><p>' + esc(item.text) + '</p></div>' +
                '</li>';
        }).join('');
    }

    function renderTable(data) {
        const body = el('an-table-body');
        if (!body) return;
        const q = (el('an-table-q') ? el('an-table-q').value : '').toLowerCase();

        let rows = data.table.slice();
        if (q) rows = rows.filter((r) => r.label.toLowerCase().indexOf(q) > -1);

        rows.sort((a, b) => {
            const av = a[tableSort.key];
            const bv = b[tableSort.key];
            const cmp = typeof av === 'string' ? av.localeCompare(bv) : (av - bv);
            return tableSort.dir === 'asc' ? cmp : -cmp;
        });

        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="7" class="an-table-empty">No categories match your filter.</td></tr>';
            return;
        }

        body.innerHTML = rows.map((r) => {
            const cls = r.trend === 'up' ? 'up' : r.trend === 'down' ? 'down' : 'flat';
            const change = r.change === null ? '<span class="an-chg flat">New</span>' :
                '<span class="an-chg ' + cls + '">' + (r.change > 0 ? '+' : '') + r.change + '%</span>';
            return '<tr data-key="' + r.key + '">' +
                '<td><b>' + esc(r.label) + '</b></td>' +
                '<td>' + numberFmt.format(r.total) + '</td>' +
                '<td>' + numberFmt.format(r.published) + '</td>' +
                '<td>' + numberFmt.format(r.draft) + '</td>' +
                '<td><span class="an-share"><i style="width:' + r.share + '%"></i></span>' + r.share + '%</td>' +
                '<td>' + r.completion + '%</td>' +
                '<td>' + change + '</td>' +
                '</tr>';
        }).join('');
    }

    function renderPeriod(data) {
        const node = el('an-period');
        if (node) {
            node.innerHTML = '<span class="an-dot" aria-hidden="true"></span>' + esc(data.range.label) +
                ' <span class="an-vs">vs ' + esc(data.range.prev_label) + '</span>';
        }
        const exp = el('an-export');
        if (exp) exp.href = exportUrl + '?' + currentQuery();
    }

    function renderAll(data) {
        state.data = data;
        state.granularity = data.range.granularity;
        renderKpis(data);
        drawCharts(data);
        renderInsights(data);
        renderTable(data);
        renderPeriod(data);
    }

    /* ---------- drill-down ---------- */
    function applyDrilldown(which, key) {
        if (which === 'type') {
            const sel = el('an-type');
            if (sel) { sel.value = key; state.type = key; }
        } else if (which === 'status') {
            const sel = el('an-status');
            if (sel) { sel.value = key; state.status = key; }
        }
        load('drilldown');
    }

    /* ---------- data loading ---------- */
    function currentQuery() {
        const p = new URLSearchParams();
        p.set('preset', state.preset);
        if (state.preset === 'custom') {
            if (state.from) p.set('from', state.from);
            if (state.to) p.set('to', state.to);
        }
        p.set('type', state.type);
        p.set('status', state.status);
        p.set('compare', state.compare ? '1' : '0');
        const gran = el('an-gran') ? el('an-gran').value : '';
        if (gran) p.set('granularity', gran);
        return p.toString();
    }

    function syncUrl() {
        try {
            const url = new URL(location.href);
            url.search = currentQuery();
            history.replaceState(null, '', url);
        } catch (e) { /* ignore */ }
    }

    function setBusy(busy) {
        const host = el('an-kpis');
        if (host) host.setAttribute('aria-busy', busy ? 'true' : 'false');
        root.classList.toggle('is-loading', busy);
    }

    async function load(reason) {
        setBusy(true);
        const refreshBtn = el('an-refresh');
        if (refreshBtn) refreshBtn.classList.add('is-loading');

        try {
            const res = await fetch(endpoint + '?' + currentQuery(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            renderAll(data);
            syncUrl();
            lastFetched = Date.now();
            if (reason === 'manual') toast('Analytics refreshed', 'success', { duration: 2200 });
            if (reason === 'drilldown') {
                const label = state.type !== 'all' ? 'Filtered by type' : 'Filtered by status';
                toast(label, 'info', { duration: 2200 });
            }
        } catch (err) {
            ['an-trend', 'an-dist-type', 'an-dist-status', 'an-dist-messages', 'an-dist-media', 'an-compare']
                .forEach((id) => setState(id, 'Could not load data.'));
            toast('Could not load analytics', 'error', { description: 'Please try again in a moment.' });
        } finally {
            setBusy(false);
            if (refreshBtn) refreshBtn.classList.remove('is-loading');
        }
    }

    /* ---------- wiring ---------- */
    const debounce = (fn, ms) => {
        let t;
        return function () {
            clearTimeout(t);
            t = setTimeout(fn, ms);
        };
    };

    function bindFilters() {
        const form = el('an-form');

        if (el('an-preset')) {
            el('an-preset').addEventListener('change', (e) => {
                state.preset = e.target.value;
                const dates = el('an-dates');
                if (dates) dates.hidden = state.preset !== 'custom';
                if (state.preset === 'custom') return; // wait for the dates
                load('filter');
            });
        }

        const dateReload = debounce(() => {
            state.from = el('an-from').value;
            state.to = el('an-to').value;
            load('filter');
        }, 350);

        if (el('an-from')) el('an-from').addEventListener('change', dateReload);
        if (el('an-to')) el('an-to').addEventListener('change', dateReload);
        if (el('an-type')) el('an-type').addEventListener('change', (e) => { state.type = e.target.value; load('filter'); });
        if (el('an-status')) el('an-status').addEventListener('change', (e) => { state.status = e.target.value; load('filter'); });
        if (el('an-gran')) el('an-gran').addEventListener('change', () => load('filter'));
        if (el('an-compare')) el('an-compare').addEventListener('change', (e) => { state.compare = e.target.checked; load('filter'); });

        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                load('filter');
            });
        }

        if (el('an-refresh')) {
            el('an-refresh').addEventListener('click', () => {
                if (Date.now() - lastFetched < 1200) return; // avoid hammering
                load('manual');
            });
        }

        if (el('an-table-q')) {
            el('an-table-q').addEventListener('input', debounce(() => {
                if (state.data) renderTable(state.data);
            }, 160));
        }

        document.querySelectorAll('.an-seg-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.an-seg-btn').forEach((b) => b.classList.remove('on'));
                btn.classList.add('on');
                state.chart = btn.dataset.chart;
                if (state.data) drawTrend(state.data);
            });
        });

        // Sortable table headers (mouse + keyboard)
        const sortBy = (th) => {
            const key = th.dataset.key;
            if (tableSort.key === key) {
                tableSort.dir = tableSort.dir === 'asc' ? 'desc' : 'asc';
            } else {
                tableSort = { key, dir: key === 'label' ? 'asc' : 'desc' };
            }
            document.querySelectorAll('.an-table th[data-key]').forEach((h) => h.setAttribute('aria-sort', 'none'));
            th.setAttribute('aria-sort', tableSort.dir === 'asc' ? 'ascending' : 'descending');
            if (state.data) renderTable(state.data);
        };

        document.querySelectorAll('.an-table th[data-key]').forEach((th) => {
            th.addEventListener('click', () => sortBy(th));
            th.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    sortBy(th);
                }
            });
        });
    }

    function bindTheme() {
        document.addEventListener('tucasa:theme', () => {
            if (state.data) drawCharts(state.data);
        });
    }

    /* ---------- boot ---------- */
    bindFilters();
    bindTheme();

    const initial = el('an-data');
    if (initial) {
        try {
            renderAll(JSON.parse(initial.textContent));
            initial.remove();
        } catch (e) {
            load('filter');
        }
    } else {
        load('filter');
    }
}

/* ---------- utils ---------- */
function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
}

function hexA(hex, alpha) {
    const h = hex.replace('#', '');
    const n = parseInt(h.length === 3 ? h.split('').map((c) => c + c).join('') : h, 16);
    return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + alpha + ')';
}
