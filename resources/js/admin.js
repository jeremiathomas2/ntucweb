/* ============================================================
   TUCASA CMS – Dashboard interactions
   ============================================================ */
import { initAnalytics } from './analytics.js';

(function () {
    'use strict';

    var UI = {};
    try { UI = JSON.parse(localStorage.getItem('tucasa-cms-ui') || '{}'); } catch (x) { UI = {}; }
    if (UI.col == null) UI.col = window.innerWidth < 1180;

    var $ = function (id) { return document.getElementById(id); };
    var dlg = $('dlg');
    var toastsEl = $('toasts');

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function csrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    function reduceMotion() {
        return matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    /* ---------- Toast notification system ---------- */
    var TOAST = {
        success: { duration: 3600 },
        info: { duration: 4500 },
        warning: { duration: 6000 },
        error: { duration: 7200 },
    };
    var TOAST_ICONS = {
        success: '<svg class="draw" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>',
        info: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.6h.01"/></svg>',
        warning: '<svg viewBox="0 0 24 24"><path d="M12 3l9 16H3z"/><path d="M12 10v4M12 17h.01"/></svg>',
        error: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/></svg>',
    };
    var openToasts = {};
    var toastSeq = 0;

    function toast(message, type, opts) {
        if (!toastsEl || message == null || message === '') return;
        opts = opts || {};
        type = TOAST[type] ? type : 'success';

        var key = type + '|' + message;
        var entry = openToasts[key];

        // Group repeated events: bump the counter of the existing toast.
        if (entry && entry.el.parentNode) {
            entry.count++;
            entry.el.querySelector('.tb b').textContent = message + ' (\u00d7' + entry.count + ')';
            entry.el.classList.remove('leaving');
            entry.el.style.animation = 'none';
            void entry.el.offsetWidth;
            entry.el.style.animation = '';
            entry.restart();
            return entry.el;
        }
        if (Object.keys(openToasts).length >= 5) {
            var oldest = toastsEl.firstElementChild;
            if (oldest && oldest.__dismiss) oldest.__dismiss();
        }

        var el = document.createElement('div');
        el.className = 'tst ' + type;
        el.dataset.key = 'k' + (++toastSeq);
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.innerHTML =
            '<span class="ti" aria-hidden="true">' + (TOAST_ICONS[type] || TOAST_ICONS.info) + '</span>' +
            '<div class="tb"><b></b>' + (opts.description ? '<p></p>' : '') +
            (opts.actionLabel ? '<a class="tact" role="button" tabindex="0"></a>' : '') +
            '</div>' +
            '<button class="tx" type="button" aria-label="Dismiss notification">&#10005;</button>' +
            (opts.duration === 0 ? '' : '<span class="tp" aria-hidden="true"></span>');

        el.querySelector('.tb b').textContent = message;
        if (opts.description) el.querySelector('.tb p').textContent = opts.description;

        var action = el.querySelector('.tact');
        if (action) {
            action.textContent = opts.actionLabel;
            action.addEventListener('click', function () {
                if (typeof opts.onAction === 'function') opts.onAction();
                dismiss();
            });
            action.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); action.click(); }
            });
        }

        var life = opts.duration != null ? opts.duration : TOAST[type].duration;
        var timer = null;
        var start = 0;
        var remaining = life;

        function schedule() {
            if (life === 0) return;
            start = Date.now();
            timer = setTimeout(dismiss, remaining);
        }
        function pause() {
            if (!timer) return;
            clearTimeout(timer); timer = null;
            remaining -= Date.now() - start;
        }
        function resume() { if (!timer && life !== 0) schedule(); }
        function dismiss() {
            if (el.__gone) return;
            el.__gone = true;
            if (timer) clearTimeout(timer);
            delete openToasts[key];
            el.classList.add('leaving');
            var finish = function () { if (el.parentNode) el.parentNode.removeChild(el); };
            if (reduceMotion()) finish();
            else setTimeout(finish, 220);
        }
        el.__dismiss = dismiss;
        entry = { el: el, count: 1, restart: function () { remaining = life; if (timer) clearTimeout(timer); timer = null; schedule(); if (el.querySelector('.tp')) { var tp = el.querySelector('.tp'); tp.style.animation = 'none'; void tp.offsetWidth; tp.style.animation = ''; } } };

        if (life !== 0) el.style.setProperty('--td', life + 'ms');
        el.querySelector('.tx').addEventListener('click', dismiss);
        el.addEventListener('mouseenter', pause);
        el.addEventListener('mouseleave', resume);

        // Swipe to dismiss (touch)
        var x0 = null, y0 = null;
        el.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
        el.addEventListener('touchend', function (e) {
            if (x0 == null) return;
            var dx = e.changedTouches[0].clientX - x0;
            var dy = e.changedTouches[0].clientY - y0;
            if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) dismiss();
            x0 = y0 = null;
        });

        toastsEl.appendChild(el);
        openToasts[key] = entry;
        schedule();
        return el;
    }

    window.Tucasa = { toast: toast, reduceMotion: reduceMotion };

    function saveUI() { try { localStorage.setItem('tucasa-cms-ui', JSON.stringify(UI)); } catch (x) {} }
    function applyUI() {
        document.body.classList.toggle('col', !!UI.col);
        document.body.classList.toggle('hide', !!UI.hide);
    }

    function toggleMenu() {
        if (window.innerWidth > 900) { UI.hide = !UI.hide; saveUI(); applyUI(); }
        else { document.body.classList.toggle('menu'); }
    }

    function closePops() {
        ['np', 'pp', 'res'].forEach(function (id) { var el = $(id); if (el) el.hidden = true; });
        var b = $('bellb'); if (b) b.setAttribute('aria-expanded', 'false');
        var p = $('pfb'); if (p) p.setAttribute('aria-expanded', 'false');
        closeRowMenus();
    }

    /* ---------- Row action (kebab) menus ----------
       The panels are lifted to <body> and positioned with fixed coordinates,
       so no transformed / clipped ancestor (e.g. the animated .content wrapper
       or the .tw scroll container) can offset them. */
    function closeRowMenus() {
        document.querySelectorAll('.rdrop:not([hidden])').forEach(function (menu) {
            menu.hidden = true;
            menu.style.left = '';
            menu.style.top = '';
            var btn = menu.__btn;
            if (btn) {
                btn.setAttribute('aria-expanded', 'false');
                var dd = btn.closest('.dd');
                if (dd) dd.classList.remove('open');
            }
        });
    }

    function positionRowMenu(btn, menu) {
        menu.hidden = false;
        menu.style.left = '0px';
        menu.style.top = '0px';
        var r = btn.getBoundingClientRect();
        var mw = menu.offsetWidth;
        var mh = menu.offsetHeight;
        var left = r.right - mw;
        if (left < 8) left = 8;
        if (left + mw > window.innerWidth - 8) left = window.innerWidth - 8 - mw;
        var top = r.bottom + 6;
        if (top + mh > window.innerHeight - 8) top = r.top - 6 - mh;
        if (top < 8) top = 8;
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';

        // Self-correct: if any ancestor establishes a containing block (e.g. a
        // transform animation that has not fully settled), the rendered position
        // drifts from the requested coordinates. Measure with the entrance
        // animation paused so its transform cannot skew the reading, then
        // compensate so the panel always lands exactly under its trigger.
        menu.style.animation = 'none';
        void menu.offsetWidth;
        var actual = menu.getBoundingClientRect();
        menu.style.animation = '';
        var dx = actual.left - left;
        var dy = actual.top - top;
        if (dx || dy) {
            menu.style.left = (left - dx) + 'px';
            menu.style.top = (top - dy) + 'px';
        }
    }

    function toggleRowMenu(btn) {
        var menu = btn.__rdrop;
        if (!menu) return;
        var wasHidden = menu.hidden;
        closeRowMenus();
        if (wasHidden) {
            positionRowMenu(btn, menu);
            btn.setAttribute('aria-expanded', 'true');
            var dd = btn.closest('.dd');
            if (dd) dd.classList.add('open');
        }
    }

    /* ---------- Content dialog ---------- */
    function openForm(opts) {
        if (!dlg) return;
        var item = opts.item || { title: '', category: '', date: '', status: 'draft', author: 'Communications office', body: '', featured: false };
        var editing = !!opts.id;
        var html = '<form class="mf" method="post" id="cf" action="' + esc(opts.action) + '">' +
            '<input type="hidden" name="_token" value="' + esc(csrf()) + '">' +
            '<input type="hidden" name="_method" value="' + esc(opts.method || 'POST') + '">' +
            '<h2>' + (editing ? 'Edit ' : 'New ') + esc(opts.singular) + '</h2>' +
            '<label>Title<input name="title" required value="' + esc(item.title) + '"></label>' +
            '<div class="r2">' +
            '<label>' + esc(opts.field) + '<input name="category" value="' + esc(item.category) + '"></label>' +
            '<label>Date<input name="date" type="date" value="' + esc(item.date) + '"></label>' +
            '</div>' +
            '<div class="r2">' +
            '<label>Status<select name="status">' +
            '<option value="draft"' + (item.status === 'draft' ? ' selected' : '') + '>Draft</option>' +
            '<option value="published"' + (item.status === 'published' ? ' selected' : '') + '>Published</option>' +
            '</select></label>' +
            '<label>Author<input name="author" value="' + esc(item.author) + '"></label>' +
            '</div>' +
            '<label>Content<textarea name="body" rows="5">' + esc(item.body) + '</textarea></label>' +
            '<label class="ck"><input type="checkbox" name="featured" value="1"' + (item.featured ? ' checked' : '') + '>Feature on the home page</label>' +
            '<div class="ft"><button class="btn bo" type="button" data-act="close">Cancel</button><button class="btn bp" type="submit">Save</button></div>' +
            '</form>';
        dlg.innerHTML = html;
        dlg.showModal();
    }

    function openNewDialog(btn) {
        openForm({
            action: btn.dataset.action,
            field: btn.dataset.field,
            singular: btn.dataset.singular,
            method: 'POST',
        });
    }

    function openEditDialog(btn) {
        if (dlg) {
            dlg.innerHTML = '<div class="mf"><h2>Loading\u2026</h2>' +
                '<div class="sk sk-line w70"></div><div class="sk sk-line w40"></div>' +
                '<div class="sk" style="height:2.6rem;border-radius:12px;margin:.4rem 0"></div>' +
                '<div class="sk" style="height:2.6rem;border-radius:12px"></div></div>';
            dlg.showModal();
        }
        fetch(btn.dataset.editUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                openForm({
                    action: data.action || btn.dataset.action,
                    field: data.field || btn.dataset.field,
                    singular: data.singular || btn.dataset.singular,
                    method: 'PUT',
                    id: btn.dataset.id,
                    item: data.item,
                });
            })
            .catch(function () { toast('Could not load item', 'error'); });
    }

    function openExportDialog(url) {
        if (!dlg) return;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var json = JSON.stringify(data, null, 2);
                dlg.innerHTML = '<div class="mf"><h2>Export data</h2>' +
                    '<p style="margin:0;color:var(--muted)">Copy this JSON to back up or move your content.</p>' +
                    '<textarea rows="10" readonly aria-label="Site data JSON">' + esc(json) + '</textarea>' +
                    '<div class="ft"><button class="btn bp" type="button" data-act="close">Done</button></div></div>';
                dlg.showModal();
            })
            .catch(function () { toast('Export failed', 'error'); });
    }

    /* ---------- Global search ---------- */
    var searchUrl = (function () {
        var m = document.querySelector('meta[name="cms-search"]');
        return m ? m.getAttribute('content') : null;
    })();
    var searchTimer = null;

    function runSearch(term) {
        var res = $('res');
        var box = $('gs');
        if (!res || !box) return;
        term = (term || '').trim();
        if (!term) { res.hidden = true; res.innerHTML = ''; return; }
        if (!searchUrl) return;
        res.innerHTML = '<div style="padding:.85rem 1rem">' +
            '<div class="sk sk-line w70"></div><div class="sk sk-line w40"></div><div class="sk sk-line"></div></div>';
        res.hidden = false;
        var mine = term;
        fetch(searchUrl + '?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (mine !== ($('gs') ? $('gs').value.trim() : mine)) return;
                var out = data.results || [];
                res.innerHTML = out.length
                    ? out.map(function (x) {
                        return '<a class="rs" href="' + esc(x.url) + '"><span>' + esc(x.title) + '</span><small>' + esc(x.subtitle) + '</small></a>';
                    }).join('')
                    : '<div class="empty" style="padding:1rem">No matches for &ldquo;' + esc(mine) + '&rdquo;</div>';
                res.hidden = false;
            })
            .catch(function () {});
    }

    /* ---------- Delegated events ---------- */
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-act]');

        // Confirm-delete pattern (two clicks).
        var cbtn = ev.target.closest('[data-confirm]');
        if (cbtn && b && b.dataset.act === cbtn.dataset.act) {
            if (cbtn.dataset.armed === '1') return; // let it submit
            ev.preventDefault();
            document.querySelectorAll('[data-confirm][data-armed="1"]').forEach(function (o) {
                o.dataset.armed = '0';
                if (o.dataset.orig) o.textContent = o.dataset.orig;
                o.classList.remove('br');
                o.classList.add('bo');
            });
            cbtn.dataset.armed = '1';
            cbtn.dataset.orig = cbtn.textContent;
            cbtn.textContent = cbtn.dataset.confirm;
            cbtn.classList.add('br');
            cbtn.classList.remove('bo');
            return;
        }

        if (!b) {
            if (!ev.target.closest('.dd,.sbox,.rdrop')) closePops();
            return;
        }

        var a = b.dataset.act;

        if (a === 'menu') { toggleMenu(); }
        else if (a === 'rowmenu') { toggleRowMenu(b); return; }
        else if (a === 'theme') {
            var r = document.documentElement;
            var dk = r.dataset.theme === 'dark' || (!r.dataset.theme && matchMedia('(prefers-color-scheme: dark)').matches);
            var next = dk ? 'light' : 'dark';
            if (!reduceMotion()) {
                r.classList.add('theme-anim');
                clearTimeout(animateTheme.h);
                animateTheme.h = setTimeout(function () { r.classList.remove('theme-anim'); }, 360);
            }
            r.dataset.theme = next;
            try { localStorage.setItem('theme', next); } catch (e) {}
            document.dispatchEvent(new CustomEvent('tucasa:theme'));
        }
        else if (a === 'new') { openNewDialog(b); }
        else if (a === 'edit') { openEditDialog(b); }
        else if (a === 'close') {
            var owner = b.closest('dialog');
            if (owner) owner.close();
            else if (dlg) dlg.close();
        }
        else if (a === 'modal') {
            var target = b.dataset.modal ? document.querySelector(b.dataset.modal) : null;
            if (target && target.showModal) target.showModal();
            return;
        }
        else if (a === 'export') { openExportDialog(b.dataset.url); }
        else if (a === 'bell') {
            var np = $('np');
            var wasHidden = np.hidden;
            closePops();
            if (wasHidden) { np.hidden = false; b.setAttribute('aria-expanded', 'true'); }
            return;
        }
        else if (a === 'prof') {
            var pp = $('pp');
            var wasH = pp.hidden;
            closePops();
            if (wasH) { pp.hidden = false; b.setAttribute('aria-expanded', 'true'); }
            return;
        }
        else if (a === 'sopen') { var sr = $('sr'); if (sr) sr.classList.add('open'); var gs = $('gs'); if (gs) gs.focus(); return; }
        else if (a === 'sclose') { var sr2 = $('sr'); if (sr2) sr2.classList.remove('open'); var gs2 = $('gs'); if (gs2) gs2.value = ''; closePops(); return; }
        else if (a === 'rail') { UI.col = !UI.col; saveUI(); applyUI(); return; }

        if (ev.target.closest('.rdrop')) closeRowMenus();
        if (b.closest('.pop') && a !== 'theme') closePops();
        else if (!ev.target.closest('.dd,.sbox,.rdrop')) closePops();
    });

    document.addEventListener('input', function (ev) {
        if (ev.target.id === 'gs') {
            clearTimeout(searchTimer);
            var val = ev.target.value;
            searchTimer = setTimeout(function () { runSearch(val); }, 180);
        }
    });

    document.addEventListener('keydown', function (ev) {
        var tg = ev.target.tagName;
        if (ev.key === '/' && tg !== 'INPUT' && tg !== 'TEXTAREA' && tg !== 'SELECT') {
            ev.preventDefault();
            var sr = $('sr'); if (sr) sr.classList.add('open');
            var gs = $('gs'); if (gs) gs.focus();
        } else if (ev.key === 'Escape') {
            closePops();
            var sr2 = $('sr'); if (sr2) sr2.classList.remove('open');
        } else if (ev.key === 'Enter' && ev.target.id === 'gs') {
            var res = $('res');
            var first = res && res.querySelector('.rs');
            if (first) { first.click(); ev.preventDefault(); }
        }
    });

    /* ---------- Bulk selection ---------- */
    function syncBulk() {
        var boxes = document.querySelectorAll('[data-bulk]');
        var checked = document.querySelectorAll('[data-bulk]:checked');
        var bar = document.querySelector('.bulkbar');
        if (bar) {
            bar.classList.toggle('on', checked.length > 0);
            var c = bar.querySelector('.sel');
            if (c) c.textContent = checked.length + ' selected';
            var go = bar.querySelector('button[type="submit"]');
            if (go) go.disabled = checked.length === 0;
        }
        var all = document.querySelector('[data-bulk-all]');
        if (all) all.checked = boxes.length > 0 && checked.length === boxes.length;
    }

    document.addEventListener('change', function (ev) {
        var t = ev.target;

        if (t.hasAttribute && t.hasAttribute('data-bulk-all')) {
            document.querySelectorAll('[data-bulk]').forEach(function (box) { box.checked = t.checked; });
            syncBulk();
            return;
        }
        if (t.hasAttribute && t.hasAttribute('data-bulk')) { syncBulk(); return; }

        if (t.dataset && t.dataset.act === 'upload' && t.files && t.files[0]) {
            var f = t.files[0];
            if (f.size > 400 * 1024) { toast('File is over 400 KB', 'warning'); t.value = ''; return; }
            if (t.form) { formLoading(t.form); t.form.submit(); }
        }
        if (t.dataset && t.dataset.act === 'pnav' && t.form) { t.form.submit(); }
        if (t.dataset && t.dataset.act === 'perpage' && t.form) { t.form.submit(); }
        if (t.id === 'flt' && t.form) { t.form.submit(); }
    });

    /* ---------- Theme animation helper ---------- */
    function animateTheme() {}
    animateTheme.h = null;

    /* ---------- Button loading / double-submit prevention ---------- */
    function setLoading(btn) {
        if (!btn || btn.classList.contains('is-loading') || btn.classList.contains('is-done')) return;
        var w = btn.offsetWidth;
        if (w) btn.style.minWidth = w + 'px';
        var hasText = btn.textContent.trim().length > 0;
        btn.classList.add('is-loading');
        btn.setAttribute('aria-busy', 'true');
        btn.innerHTML = '<span class="spin" aria-hidden="true"></span>' + (hasText ? '<span class="btn-now"></span>' : '');
        if (hasText) btn.querySelector('.btn-now').textContent = btn.dataset.loadingText || 'Working\u2026';
        btn.disabled = true;
    }

    function formLoading(form) {
        var btn = form.querySelector('button[type="submit"].btn');
        if (btn) setLoading(btn);
    }

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form || form.nodeName !== 'FORM' || form.dataset.noLoading === '1') return;
        var btn = form.querySelector('button[type="submit"].btn');
        if (!btn) return;
        if (btn.classList.contains('is-loading')) { ev.preventDefault(); return; }
        setLoading(btn);
    }, true);

    /* ---------- Page transitions on internal navigation ---------- */
    document.addEventListener('click', function (ev) {
        var a = ev.target.closest('a');
        if (!a || ev.defaultPrevented) return;
        if (ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download')) return;
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) return;
        var url;
        try { url = new URL(a.href, location.href); } catch (e) { return; }
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search) return;

        ev.preventDefault();
        var content = document.querySelector('.content');
        var go = function () { location.href = a.href; };
        if (!content || reduceMotion()) { go(); return; }
        content.classList.add('leaving');
        setTimeout(go, 160);
    });

    /* ---------- KPI count-up ---------- */
    function fmtNum(v, dec, grouped) {
        var s = dec ? v.toFixed(dec) : String(Math.round(v));
        if (!grouped) return s;
        var parts = s.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return parts.join('.');
    }

    function countUp(el) {
        if (!el || el.dataset.counted === '1') return;
        var raw = el.textContent.trim();
        var m = raw.match(/^([^\d\-+]*)(-?[\d,]+(?:\.\d+)?)([^\d]*)$/);
        if (!m) return;
        var num = parseFloat(m[2].replace(/,/g, ''));
        if (!isFinite(num) || num === 0) { el.dataset.counted = '1'; return; }
        el.dataset.counted = '1';
        if (reduceMotion()) return;
        var prefix = m[1];
        var suffix = m[3];
        var dec = (m[2].split('.')[1] || '').length;
        var grouped = m[2].indexOf(',') > -1;
        var dur = Math.min(760, 420 + String(Math.round(num)).length * 40);
        var t0 = null;
        function frame(ts) {
            if (t0 === null) t0 = ts;
            var p = Math.min(1, (ts - t0) / dur);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = prefix + fmtNum(num * eased, dec, grouped) + suffix;
            if (p < 1) requestAnimationFrame(frame);
            else el.textContent = raw;
        }
        requestAnimationFrame(frame);
    }

    /* ---------- Deferred init ---------- */
    applyUI();
    syncBulk();

    // Lift every row menu out of the scrollable table so fixed coordinates are exact.
    document.querySelectorAll('.rdrop').forEach(function (menu) {
        var dd = menu.closest('.dd');
        var btn = dd ? dd.querySelector('[data-act="rowmenu"]') : null;
        if (!btn) return;
        menu.__btn = btn;
        btn.__rdrop = menu;
        document.body.appendChild(menu);
    });

    // Row menus are anchored with fixed coordinates, so keep them closed on scroll/resize.
    window.addEventListener('resize', closeRowMenus);
    window.addEventListener('scroll', closeRowMenus, true);

    document.querySelectorAll('.st b').forEach(countUp);

    initAnalytics({ toast: toast, reduceMotion: reduceMotion });

    var bell = $('bellb');
    var bdg = $('bdg');
    if (bell && bdg && !bdg.hidden) {
        setTimeout(function () {
            bell.classList.add('ring');
            setTimeout(function () { bell.classList.remove('ring'); }, 1000);
        }, 420);
    }

    if (window.__cmsErrors && window.__cmsErrors.length) {
        toast(window.__cmsErrors.length > 1 ? window.__cmsErrors.length + ' issues need your attention' : window.__cmsErrors[0],
            'error',
            { description: window.__cmsErrors.length > 1 ? window.__cmsErrors[0] : null });
    }

    var initial = document.body.getAttribute('data-toast');
    if (initial) toast(initial, document.body.getAttribute('data-toast-type') || 'success');
})();
