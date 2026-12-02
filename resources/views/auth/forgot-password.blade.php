@extends('layouts.auth')

@section('title', 'Reset password – TUCASA CMS')

@section('form')
<div class="acard">
    <div class="auth-head">
        <span class="alogo">
            <img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="TUCASA CMS logo">
        </span>
        <h1>Forgot your password?</h1>
        <p>Enter your email and we will send you a reset link.</p>
    </div>

    @if (session('status'))
        <div class="alert ok" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert err" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ route('password.email') }}">
        @csrf

        <div class="afield">
            <label for="email">Email address</label>
            <div class="ip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com">
            </div>
        </div>

        <button type="submit" class="btn bp abtn">Email reset link</button>
    </form>
</div>

<p class="auth-alt"><a class="alink" href="{{ route('login') }}">Back to sign in</a></p>
@endsection
