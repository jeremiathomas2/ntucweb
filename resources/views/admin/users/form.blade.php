@extends('layouts.admin')

@section('title', ($mode === 'create' ? 'New user' : 'Edit user').' – TUCASA CMS')

@section('content')
@php($editing = $mode === 'edit')
@php($action = $editing ? route('admin.users.update', $user) : route('admin.users.store'))

<form class="fs card" method="post" action="{{ $action }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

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

    <div class="r2">
        <label>
            Role
            <select name="role_id" required>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}" @selected((int) old('role_id', $user->role_id) === $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
            @error('role_id')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>

        <label>
            Password {{ $editing ? '(leave blank to keep current)' : '' }}
            <input name="password" type="password" minlength="8" @required(! $editing) autocomplete="new-password">
            @error('password')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>
    </div>

    <label class="ck">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
        Account is active and may sign in
    </label>

    <div class="ft" style="justify-content:flex-start">
        <button class="btn bp" type="submit">{{ $editing ? 'Save changes' : 'Create user' }}</button>
        <a class="btn bo" href="{{ route('admin.users.index') }}">Cancel</a>
    </div>
</form>
@endsection
