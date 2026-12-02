@extends('layouts.admin')

@section('title', 'Roles & permissions – TUCASA CMS')

@section('content')
@php
    use Illuminate\Support\Facades\Auth;
    $canManage = Auth::user()->hasPermission('roles.manage');
@endphp

<div class="sum">
    <div class="chip"><b>{{ $rolesTotal }}</b><small>Roles</small></div>
    <div class="chip"><b>{{ $permissionTotal }}</b><small>Permissions</small></div>
    <div class="chip"><b>{{ $assignedUsers }}</b><small>Assigned users</small></div>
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
                        <div class="racell">
                            @if ($role->is_locked)
                                <span class="pill dr">Built-in</span>
                            @endif
                            @if ($canManage)
                                <div class="dd rac">
                                    <button class="kebab" type="button" data-act="rowmenu" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $role->name }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>
                                    </button>
                                    <div class="rdrop" role="menu" hidden>
                                        <a role="menuitem" href="{{ route('admin.roles.edit', $role) }}">@include('admin.partials.action-icon', ['name' => 'edit'])Edit</a>
                                        @unless ($role->is_locked || $role->users_count)
                                            <form method="post" action="{{ route('admin.roles.destroy', $role) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" role="menuitem" class="danger" data-confirm="Confirm delete">@include('admin.partials.action-icon', ['name' => 'delete'])Delete</button>
                                            </form>
                                        @endunless
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $roles])
@endsection
