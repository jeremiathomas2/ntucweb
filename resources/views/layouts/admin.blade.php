<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', ($pageTitle ?? 'Dashboard').' – TUCASA CMS')</title>
<link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/PCM.png') }}">
<link rel="apple-touch-icon" href="{{ Vite::asset('resources/images/PCM.png') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="cms-search" content="{{ route('admin.search') }}">
<script>
    (function () {
        try {
            var t = localStorage.getItem('theme');
            if (t) document.documentElement.dataset.theme = t;
        } catch (e) {}
    })();
</script>
@fonts
@vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body data-toast="{{ session('toast') }}" data-toast-type="{{ session('toast_type') }}">
<div class="app">
@include('admin.partials.sidebar')
<div class="scrim" data-act="menu"></div>
<div class="main">
@include('admin.partials.topbar')
<main class="content">
@yield('content')
</main>
</div>
</div>
<dialog id="dlg"></dialog>
<div class="toasts" id="toasts" role="region" aria-label="Notifications" aria-live="polite" aria-atomic="false"></div>
@if ($errors->any())
<script>window.__cmsErrors = @json($errors->all());</script>
@endif
</body>
</html>
