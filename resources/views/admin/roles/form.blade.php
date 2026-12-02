@extends('layouts.admin')

@section('title', ($mode === 'create' ? 'New role' : 'Edit role').' – TUCASA CMS')

@section('content')
@php
    $editing = $mode === 'edit';
    $isAdmin = $role->exists && $role->isAdmin();
    $locked = $role->exists && $role->is_locked;
    $action = $editing ? route('admin.roles.update', $role) : route('admin.roles.store');
    $selected = old('permissions', $role->permissions->pluck('slug')->all());
@endphp

<form class="fs card" method="post" action="{{ $action }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <label>
        Role name
        <input name="name" value="{{ old('name', $role->name) }}" required autofocus>
        @error('name')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
    </label>

    <div class="r2">
        <label>
            Identifier <span style="color:var(--muted);font-weight:600">(lowercase, dashes)</span>
            <input name="slug" value="{{ old('slug', $role->slug) }}" pattern="[a-z0-9-]+" @readonly($locked) @disabled($locked) required>
            @if ($locked)
                <input type="hidden" name="slug" value="{{ $role->slug }}">
            @endif
            @error('slug')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>

        <label>
            Description
            <input name="description" value="{{ old('description', $role->description) }}">
            @error('description')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        </label>
    </div>

    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem">
            <strong>Permissions</strong>
            <small style="color:var(--muted)">{{ count($selected) }} of {{ $permissionTotal }} selected</small>
        </div>

        @if ($isAdmin)
            <div class="card" style="margin-top:.6rem;padding:.9rem 1rem;color:var(--muted)">
                The Administrator role always has full access to every module. Permissions cannot be restricted.
            </div>
        @else
            <div class="perm" style="margin-top:.6rem">
                @foreach ($catalogue as $group => $items)
                    <span class="pgrp">{{ $group }}</span>
                    @foreach ($items as $slug => $label)
                        <label>
                            <input type="checkbox" name="permissions[]" value="{{ $slug }}" @checked(in_array($slug, $selected, true))>
                            {{ $label }}
                        </label>
                    @endforeach
                @endforeach
            </div>
            @error('permissions')<small style="color:var(--red);font-weight:600">{{ $message }}</small>@enderror
        @endif
    </div>

    <div class="ft" style="justify-content:flex-start">
        <button class="btn bp" type="submit">{{ $editing ? 'Save role' : 'Create role' }}</button>
        <a class="btn bo" href="{{ route('admin.roles.index') }}">Cancel</a>
    </div>
</form>
@endsection
