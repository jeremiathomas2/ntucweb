@extends('layouts.auth')

@section('title', 'Sign in – TUCASA CMS')

@section('form')
<div class="acard">
    <div class="auth-head">
        <span class="alogo">
            <img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="TUCASA CMS logo">
        </span>
        <h1>Welcome back</h1>
        <p>Sign in to manage the TUCASA website.</p>
    </div>

    @if ($errors->any())
        <div class="alert err" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="alert ok" role="status">{{ session('status') }}</div>
    @endif

    <form method="post" action="{{ route('login.store') }}">
        @csrf

        <div class="afield">
            <label for="email">Email address</label>
            <div class="ip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com">
            </div>
        </div>

        <div class="afield">
            <label for="password">Password</label>
            <div class="ip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
                <button type="button" class="pwtoggle" data-pw="password" aria-label="Show password">
                    <svg class="eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A9.7 9.7 0 0 1 12 6c6.4 0 10 6 10 6a17.7 17.7 0 0 1-3 3.7M6.1 6.1A17 17 0 0 0 2 12s3.6 7 10 7a9.6 9.6 0 0 0 4.2-.9"/></svg>
                </button>
            </div>
        </div>

        <div class="arow">
            <label class="ck"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>
            <a class="alink" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <button type="submit" class="btn bp abtn" id="loginBtn">
            <span class="spin" aria-hidden="true"></span>
            <span class="label">Sign in</span>
        </button>
    </form>
</div>

<p class="auth-alt"><a class="alink" href="{{ route('home') }}">&larr; Back to website</a></p>

<script>
    (function () {
        'use strict';
        var form = document.querySelector('.acard form');
        if (!form) return;

        var email = form.querySelector('#email');
        var password = form.querySelector('#password');
        var btn = form.querySelector('.abtn');

        function ready() {
            return !!(email && email.value.trim()) && !!(password && password.value);
        }

        function sync() {
            if (!btn || btn.classList.contains('is-loading')) return;
            btn.disabled = !ready();
        }

        if (email) email.addEventListener('input', sync);
        if (password) password.addEventListener('input', sync);
        if (email) email.addEventListener('change', sync);
        if (password) password.addEventListener('change', sync);

        // Reflect autofilled values (some browsers fill without firing input).
        sync();
        window.addEventListener('load', sync);
        window.setTimeout(sync, 300);

        form.addEventListener('submit', function () {
            if (!btn || btn.classList.contains('is-loading') || !ready()) return;
            btn.classList.add('is-loading');
            btn.setAttribute('aria-busy', 'true');
            var label = btn.querySelector('.label');
            if (label) label.textContent = 'Signing in\u2026';
            // Disable on the next tick: disabling the submitter *during* the
            // submit event would cancel the submission and hang the spinner.
            window.setTimeout(function () { btn.disabled = true; }, 0);
        });
    })();
</script>
@endsection
