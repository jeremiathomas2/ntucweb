// nav (mobile menu)
(function () {
    var nav = document.getElementById('nav');
    var burger = document.getElementById('burger');
    if (!nav || !burger) return;
    burger.addEventListener('click', function () {
        var open = nav.classList.toggle('open');
        burger.setAttribute('aria-expanded', open);
    });
    nav.addEventListener('click', function (e) {
        if (e.target.tagName === 'A') nav.classList.remove('open');
    });
})();

// theme toggle
(function () {
    var btn = document.getElementById('theme');
    if (!btn) return;
    btn.addEventListener('click', function () {
        var r = document.documentElement;
        var dark = r.dataset.theme === 'dark' || (!r.dataset.theme && matchMedia('(prefers-color-scheme: dark)').matches);
        var next = dark ? 'light' : 'dark';
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            r.classList.add('theme-anim');
            clearTimeout(btn._t);
            btn._t = setTimeout(function () { r.classList.remove('theme-anim'); }, 360);
        }
        r.dataset.theme = next;
        try { localStorage.setItem('theme', next); } catch (e) {}
    });
})();

// page transitions on internal navigation
(function () {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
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
        var main = document.querySelector('main');
        var go = function () { location.href = a.href; };
        if (!main) { go(); return; }
        main.classList.add('leaving');
        setTimeout(go, 160);
    });
})();

// highlights slider
(function () {
    var s = [].slice.call(document.querySelectorAll('.slide'));
    var d = [].slice.call(document.querySelectorAll('#dots b'));
    var next = document.getElementById('next');
    var prev = document.getElementById('prev');
    if (!s.length || !next || !prev) return;
    var i = 0, t;
    function go(n) {
        s[i].classList.remove('on');
        d[i].classList.remove('on');
        i = (n + s.length) % s.length;
        s[i].classList.add('on');
        d[i].classList.add('on');
    }
    function run() {
        clearInterval(t);
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) t = setInterval(function () { go(i + 1); }, 5500);
    }
    next.addEventListener('click', function () { go(i + 1); run(); });
    prev.addEventListener('click', function () { go(i - 1); run(); });
    run();
})();

// interactive globe (home hero)
(function () {
    var c = document.getElementById('globe');
    var hero = document.getElementById('home');
    if (!c || !hero) return;
    var x = c.getContext('2d'), P = {
        af: [[-17, 21], [-10, 30], [-6, 36], [10, 37], [22, 33], [32, 31], [35, 28], [43, 12], [51, 12], [40, -3], [40, -15], [35, -25], [27, -34], [18, -34], [12, -17], [9, -1], [8, 4], [-8, 4], [-17, 14]],
        eu: [[-10, 36], [-9, 43], [-2, 48], [4, 52], [10, 55], [20, 60], [30, 70], [40, 66], [40, 50], [28, 41], [20, 40], [12, 38], [0, 38]],
        as: [[40, 66], [30, 70], [70, 73], [110, 77], [140, 72], [170, 66], [140, 50], [130, 35], [122, 30], [110, 20], [105, 10], [100, 2], [95, 18], [80, 8], [73, 20], [58, 25], [50, 30], [43, 12], [35, 28], [32, 31], [28, 41], [40, 50]],
        na: [[-165, 66], [-140, 70], [-95, 72], [-60, 60], [-55, 48], [-70, 42], [-80, 25], [-97, 20], [-90, 15], [-80, 8], [-105, 20], [-118, 32], [-125, 48], [-150, 60]],
        sa: [[-80, 8], [-60, 10], [-35, -6], [-40, -22], [-58, -38], [-68, -55], [-75, -45], [-72, -20], [-81, -5]],
        au: [[114, -22], [130, -12], [142, -11], [153, -27], [145, -39], [130, -32], [115, -34]]
    };
    function inside(p, lo, la) {
        var r = false;
        for (var i = 0, j = p.length - 1; i < p.length; j = i++) {
            var a = p[i], b = p[j];
            if ((a[1] > la) != (b[1] > la) && lo < (b[0] - a[0]) * (la - a[1]) / (b[1] - a[1]) + a[0]) r = !r;
        }
        return r;
    }
    var pts = [], cols = ['#3eade9', '#1b7fb5', '#7b4a98', '#3eade9', '#e53a3b'];
    for (var la = -70; la <= 78; la += 4) {
        var st = 4 / Math.max(.3, Math.cos(la * Math.PI / 180));
        for (var lo = -180; lo < 180; lo += st) {
            for (var k in P) if (inside(P[k], lo, la)) { pts.push([lo * Math.PI / 180, la * Math.PI / 180, cols[(Math.abs(Math.round(lo * 7 + la * 13))) % cols.length], k === 'af' ? 1 : 0]); break; }
        }
    }
    var rot = 0.5, W, H, R, dpr, tilt = .35, tiltT = .35, vel = .004, mx = -999, my = -999, drag = false, lx = 0, ly = 0, base = matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : .004;
    c.style.cursor = 'grab';
    c.style.touchAction = 'pan-y';
    function pos(e) { var r = c.getBoundingClientRect(); mx = (e.clientX - r.left) * (W / r.width); my = (e.clientY - r.top) * (H / r.height); }
    hero.addEventListener('pointermove', pos);
    hero.addEventListener('pointerleave', function () { if (!drag) mx = my = -999; });
    c.addEventListener('pointerdown', function (e) { drag = true; lx = e.clientX; ly = e.clientY; c.setPointerCapture(e.pointerId); c.style.cursor = 'grabbing'; pos(e); });
    c.addEventListener('pointermove', function (e) { if (!drag) return; var dx = e.clientX - lx, dy = e.clientY - ly; lx = e.clientX; ly = e.clientY; rot += dx * .008; vel = dx * .008; tiltT = Math.max(-.5, Math.min(1.1, tiltT + dy * .004)); });
    function up() { drag = false; c.style.cursor = 'grab'; }
    c.addEventListener('pointerup', up);
    c.addEventListener('pointercancel', up);
    function size() { dpr = Math.min(devicePixelRatio || 1, 2); W = c.clientWidth; H = c.clientHeight; c.width = W * dpr; c.height = H * dpr; R = W * .42; }
    size();
    addEventListener('resize', size);
    function draw() {
        x.setTransform(dpr, 0, 0, dpr, 0, 0); x.clearRect(0, 0, W, H);
        var cx = W / 2, cy = H / 2;
        var g = x.createRadialGradient(cx - R * .3, cy - R * .3, R * .1, cx, cy, R);
        g.addColorStop(0, 'rgba(62,173,233,.22)'); g.addColorStop(1, 'rgba(123,74,152,.14)');
        x.beginPath(); x.arc(cx, cy, R, 0, 7); x.fillStyle = g; x.fill(); x.lineWidth = 1.5; x.strokeStyle = 'rgba(123,74,152,.35)'; x.stroke();
        x.strokeStyle = 'rgba(62,173,233,.22)'; x.lineWidth = 1;
        for (var m = -60; m <= 60; m += 30) { var y = Math.sin(m * Math.PI / 180) * R, rr = Math.cos(m * Math.PI / 180) * R; x.beginPath(); x.ellipse(cx, cy - y, rr, rr * .12, 0, 0, 7); x.stroke(); }
        for (var n = 0; n < 6; n++) { var a = rot + n * Math.PI / 6; x.beginPath(); x.ellipse(cx, cy, Math.abs(Math.sin(a)) * R, R, 0, 0, 7); x.stroke(); }
        var cr = Math.cos(tilt), sr = Math.sin(tilt);
        for (var i = 0; i < pts.length; i++) {
            var p = pts[i], l = p[0] + rot, la = p[1], X = Math.cos(la) * Math.sin(l), Y = Math.sin(la), Z = Math.cos(la) * Math.cos(l);
            var Y2 = Y * cr - Z * sr, Z2 = Y * sr + Z * cr; if (Z2 < 0) continue;
            var sx = cx + X * R, sy = cy - Y2 * R, nr = Math.max(0, 1 - Math.hypot(sx - mx, sy - my) / (R * .5));
            x.globalAlpha = Math.min(1, .35 + .65 * Z2 + nr * .5);
            x.fillStyle = nr > .35 ? '#e53a3b' : p[2];
            x.beginPath(); x.arc(sx, sy, (p[3] ? 2.3 : 1.8) * (W / 460) * (.6 + .5 * Z2) * (1 + nr * 1.6), 0, 7); x.fill();
        }
        x.globalAlpha = 1;
        if (mx > -900 && Math.hypot(mx - cx, my - cy) < R) {
            var gg = x.createRadialGradient(mx, my, 0, mx, my, R * .5);
            gg.addColorStop(0, 'rgba(229,58,59,.22)'); gg.addColorStop(1, 'rgba(229,58,59,0)');
            x.fillStyle = gg; x.beginPath(); x.arc(cx, cy, R, 0, 7); x.fill();
        }
        x.save(); x.translate(cx, cy); x.rotate(-tilt); x.strokeStyle = 'rgba(229,58,59,.55)'; x.setLineDash([2, 7]); x.lineWidth = 2;
        x.beginPath(); x.ellipse(0, 0, R * 1.16, R * .34, 0, 0, 7); x.stroke(); x.restore();
        var hov = mx > -900, nx = hov ? Math.max(-1, Math.min(1, (mx - W / 2) / (W / 2))) : 0, ny = hov ? Math.max(-1, Math.min(1, (my - H / 2) / (H / 2))) : 0;
        if (drag) { tilt += (tiltT - tilt) * .2; } else { vel += (base + nx * .012 - vel) * .04; rot += vel; tilt += (tiltT + ny * .25 - tilt) * .06; }
        requestAnimationFrame(draw);
    }
    draw();
})();
