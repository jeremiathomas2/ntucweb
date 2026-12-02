@extends('layouts.admin')

@section('title', 'Roles & permissions – TUCASA CMS')

@section('content')
@php
    use Illuminate\Support\Facades\Auth;
    $canManage = Auth::user()->hasPermission('roles.manage');
@endphp

<div class="sum">
    <div class="chip"><b>{{ $roles->count() }}</b><small>Roles</small></div>
    <div class="chip"><b>{{ $permissionTotal }}</b><small>Permissions</small></div>
    <div class="chip"><b>{{ $roles->sum('users_count') }}</b><small>Assigned users</small></div>
</div>

<div class="tb">
    <span style="color:var(--muted)">Roles define which modules and actions a user can reach.</span>
    @if ($canManage)
        <a class="btn bp" href="{{ route('admin.roles.create') }}">New role</a>
    @endif
</div>

<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Role</th>
                <th>Identifier</th>
                <th>Permissions</th>
                <th>Users</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($roles as $role)
                <tr>
                    <td>
                        <b>{{ $role->name }}</b>
                        <small>{{ $role->description }}</small>
                    </td>
                    <td><code>{{ $role->slug }}</code></td>
                    <td>
                        @if ($role->isAdmin())
                            <span class="pill pub">Full access</span>
                        @else
                            {{ $role->permissions->count() }} of {{ $permissionTotal }}
                        @endif
                    </td>
                    <td>{{ $role->users_count }}</td>
                    <td>
                        <div class="ra">
                            @if ($role->is_locked)
                                <span class="pill dr">Built-in</span>
                            @endif
                            @if ($canManage)
                                <a class="btn bo bs" href="{{ route('admin.roles.edit', $role) }}">Edit</a>
                                @unless ($role->is_locked || $role->users_count)
                                    <form class="inl" method="post" action="{{ route('admin.roles.destroy', $role) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn bo bs" type="submit" data-confirm="Confirm delete">Delete</button>
                                    </form>
                                @endunless
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
