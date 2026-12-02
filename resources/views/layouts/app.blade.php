<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', $settings['name'].' – Web')</title>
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
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="top"><div class="wrap">
<span class="verse">{{ $settings['verse'] }}</span>
<ul>
@if ($settings['phone'])
<li><a href="{{ route('contacts') }}">{{ $settings['phone'] }}</a></li>
@endif
@if ($settings['email'])
<li><a href="{{ route('contacts') }}">{{ $settings['email'] }}</a></li>
@endif
@php $socials = ['facebook' => 'Facebook', 'youtube' => 'YouTube', 'instagram' => 'Instagram']; @endphp
@if (collect($socials)->contains(fn ($label, $key) => filled($settings[$key] ?? null)))
<li class="soc">
@if ($settings['facebook'])<a href="{{ $settings['facebook'] }}" aria-label="Facebook" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M13 22v-8h3l.5-3.5H13V8.3c0-1 .4-1.8 1.8-1.8h1.8V3.4C16.2 3.3 15.2 3.2 14 3.2c-2.6 0-4.4 1.6-4.4 4.5v2.8H6.6V14h3v8z"/></svg></a>@endif
@if ($settings['youtube'])<a href="{{ $settings['youtube'] }}" aria-label="YouTube" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8zM10 15V9l5.2 3z"/></svg></a>@endif
@if ($settings['instagram'])<a href="{{ $settings['instagram'] }}" aria-label="Instagram" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M7.5 3h9A4.5 4.5 0 0 1 21 7.5v9a4.5 4.5 0 0 1-4.5 4.5h-9A4.5 4.5 0 0 1 3 16.5v-9A4.5 4.5 0 0 1 7.5 3zm0 1.8A2.7 2.7 0 0 0 4.8 7.5v9a2.7 2.7 0 0 0 2.7 2.7h9a2.7 2.7 0 0 0 2.7-2.7v-9a2.7 2.7 0 0 0-2.7-2.7zM12 7.8a4.2 4.2 0 1 1 0 8.4 4.2 4.2 0 0 1 0-8.4zm0 1.8a2.4 2.4 0 1 0 0 4.8 2.4 2.4 0 0 0 0-4.8z"/></svg></a>@endif
</li>
@endif
<li><button class="tbtn" id="theme" aria-label="Toggle light or dark theme">Theme</button></li>
</ul></div></div>

<header class="main"><div class="wrap">
<a class="logo" href="{{ route('home') }}"><img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="{{ $settings['name'] }} logo"><span>{{ $settings['name'] }}<small>{{ $settings['tagline'] }}</small></span></a>
<nav id="nav" aria-label="Main"><ul>
@foreach ($navPages as $page)
<li><a href="{{ route($page->slug) }}" @class(['on' => request()->routeIs($page->slug)])>{{ $page->title }}</a></li>
@endforeach
</ul></nav>
<div class="hd-actions"><a class="btn btn-r" href="{{ route('contacts') }}">Give</a>
<button class="burger" id="burger" aria-label="Open menu" aria-expanded="false" aria-controls="nav"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button></div>
</div></header>

<main>
@yield('content')
</main>

<footer><div class="wrap">
<div class="fg">
<div><a class="logo" href="{{ route('home') }}" style="color:#fff!important"><img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="{{ $settings['name'] }} logo">{{ $settings['name'] }}</a><p style="margin-top:1rem">Sharing hope, health and wholeness through the {{ $settings['tagline'] }}.</p></div>
<div><h4>Explore</h4><ul>@foreach ($navPages as $page)<li><a href="{{ route($page->slug) }}">{{ $page->title }}</a></li>@endforeach</ul></div>
<div><h4>Useful links</h4><ul><li><a href="https://www.adventist.org">Adventist.org</a></li><li><a href="https://ntuctucasa.adventistafrica.org/">Adventist Africa</a></li><li><a href="{{ route('contacts') }}">Find a church</a></li><li><a href="{{ route('contacts') }}">Give online</a></li><li><a href="{{ route('contacts') }}">Prayer requests</a></li></ul></div>
<div><h4>Stay connected</h4><p>Get news and events in your inbox.</p><form class="news-f" onsubmit="event.preventDefault();this.querySelector('input').value='';this.querySelector('button').textContent='Subscribed'"><input type="email" required placeholder="Your email" aria-label="Email address"><button class="btn btn-r" type="submit">Join</button></form></div>
</div>
<div class="bar"><span>&copy; {{ date('Y') }} {{ $settings['name'] }}. All rights reserved.</span><ul><li><a href="{{ route('contacts') }}">Privacy</a></li><li><a href="{{ route('contacts') }}">Terms</a></li><li><a href="{{ route('home') }}">Back to top</a></li></ul></div>
</div></footer>
</body>
</html>
