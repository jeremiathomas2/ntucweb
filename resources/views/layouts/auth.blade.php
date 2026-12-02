<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Sign in – TUCASA CMS')</title>
<link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/PCM.png') }}">
<link rel="apple-touch-icon" href="{{ Vite::asset('resources/images/PCM.png') }}">
<script>
    (function () {
        try {
            var t = localStorage.getItem('theme');
            if (t) document.documentElement.dataset.theme = t;
        } catch (e) {}
    })();
</script>
@fonts
@vite(['resources/css/admin.css'])
</head>
<body class="authpage">
<div class="auth">
    <aside class="auth-aside">
        <div class="abrand">
            <img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="TUCASA CMS logo">
            <span>TUCASA CMS<small>Website manager</small></span>
        </div>

        <div class="ablurb">
            <h2>Manage the TUCASA website with confidence.</h2>
            <p>Publish news and events, keep every page in order and hear from your visitors — all from one secure dashboard.</p>
            <ul>
                <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>Write and publish in seconds</li>
                <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>Track enquiries as they arrive</li>
                <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>Works on phone, tablet and desktop</li>
            </ul>
        </div>

        <p class="afoot">Copyright &copy; 2026 TUCASA NTUC. All rights reserved.</p>
    </aside>

    <main class="auth-main">
        <div class="auth-box">
            <div class="auth-top">
                <button class="ib" data-act="theme" id="themeb" type="button" aria-label="Toggle light or dark theme" title="Toggle light or dark theme">
                    <svg class="ic-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    <svg class="ic-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                </button>
            </div>

            @yield('form')
        </div>
    </main>
</div>

<script>
    (function () {
        'use strict';
        document.addEventListener('click', function (ev) {
            var themeBtn = ev.target.closest('[data-act="theme"]');
            if (themeBtn) {
                var root = document.documentElement;
                var dark = root.dataset.theme === 'dark' || (!root.dataset.theme && matchMedia('(prefers-color-scheme: dark)').matches);
                var next = dark ? 'light' : 'dark';
                root.dataset.theme = next;
                try { localStorage.setItem('theme', next); } catch (e) {}
                return;
            }

            var pwBtn = ev.target.closest('[data-pw]');
            if (pwBtn) {
                var input = document.getElementById(pwBtn.dataset.pw);
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                pwBtn.classList.toggle('on', show);
                pwBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            }
        });
    })();
</script>
</body>
</html>
