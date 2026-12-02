@extends('layouts.auth')

@section('title', 'Set a new password – TUCASA CMS')

@section('form')
<div class="acard">
    <div class="auth-head">
        <span class="alogo">
            <img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="TUCASA CMS logo">
        </span>
        <h1>Set a new password</h1>
        <p>Choose a strong password for your account.</p>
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

    <form method="post" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="afield">
            <label for="email">Email address</label>
            <div class="ip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" placeholder="you@example.com">
            </div>
        </div>

        <div class="afield">
            <label for="password">New password</label>
            <div class="ip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" required autofocus autocomplete="new-password" placeholder="At least 8 characters">
                <button type="button" class="pwtoggle" data-pw="password" aria-label="Show password">
                    <svg class="eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A9.7 9.7 0 0 1 12 6c6.4 0 10 6 10 6a17.7 17.7 0 0 1-3 3.7M6.1 6.1A17 17 0 0 0 2 12s3.6 7 10 7a9.6 9.6 0 0 0 4.2-.9"/></svg>
                </button>
            </div>
        </div>

        <div class="afield">
            <label for="password_confirmation">Confirm new password</label>
            <div class="ip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Re-enter your password">
                <button type="button" class="pwtoggle" data-pw="password_confirmation" aria-label="Show password">
                    <svg class="eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A9.7 9.7 0 0 1 12 6c6.4 0 10 6 10 6a17.7 17.7 0 0 1-3 3.7M6.1 6.1A17 17 0 0 0 2 12s3.6 7 10 7a9.6 9.6 0 0 0 4.2-.9"/></svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn bp abtn">Reset password</button>
    </form>
</div>

<p class="auth-alt"><a class="alink" href="{{ route('login') }}">Back to sign in</a></p>
@endsection
