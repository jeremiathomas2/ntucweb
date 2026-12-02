@extends('layouts.admin')

@section('title', 'My profile – TUCASA CMS')

@section('content')
<div class="two">
    <form class="fs card" method="post" action="{{ route('admin.profile.update') }}">
        @csrf
        @method('PUT')
        <h2>Profile</h2>

        <label>
            Full name
            <input name="name" value="{{ old('name', $user->name) }}" required autofocus>
            @error('name')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>

        <label>
            Email address
            <input name="email" type="email" value="{{ old('email', $user->email) }}" required>
            @error('email')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>

        <p style="color:var(--muted);margin:0">
            Role: <b>{{ $user->role?->name ?? 'No role' }}</b>@if ($user->last_login_at)<br>Last sign-in: {{ $user->last_login_at->isoFormat('MMM D, YYYY HH:mm') }}@endif
        </p>

        <div class="ft" style="justify-content:flex-start">
            <button class="btn bp" type="submit">Save profile</button>
        </div>
    </form>

    <form class="fs card" method="post" action="{{ route('admin.profile.password') }}">
        @csrf
        @method('PUT')
        <h2>Change password</h2>

        <label>
            Current password
            <input name="current_password" type="password" required autocomplete="current-password">
            @error('current_password')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>

        <div class="r2">
            <label>
                New password
                <input name="password" type="password" minlength="8" required autocomplete="new-password">
            </label>

            <label>
                Confirm new password
                <input name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
            </label>
        </div>
        @error('password')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror

        <div class="ft" style="justify-content:flex-start">
            <button class="btn bp" type="submit">Change password</button>
        </div>
    </form>
</div>
@endsection
