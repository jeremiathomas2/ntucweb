@extends('layouts.admin')

@section('title', 'Users – TUCASA CMS')

@section('content')
@php
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Str;

    $actor = Auth::user();
    $canCreate = $actor->hasPermission('users.create');
    $canUpdate = $actor->hasPermission('users.update');
    $canDelete = $actor->hasPermission('users.delete');
@endphp

<div class="sum">
    <div class="chip"><b>{{ $stats['total'] }}</b><small>Total users</small></div>
    <div class="chip"><b>{{ $stats['active'] }}</b><small>Active</small></div>
    <div class="chip"><b>{{ $stats['inactive'] }}</b><small>Deactivated</small></div>
    <div class="chip"><b>{{ $stats['admins'] }}</b><small>Administrators</small></div>
</div>

<form class="tb" method="get" action="{{ route('admin.users.index') }}">
    <input type="search" name="q" value="{{ $q }}" placeholder="Search by name or email" aria-label="Search users">
    <select name="role" aria-label="Filter by role">
        <option value="all">All roles</option>
        @foreach ($roles as $r)
            <option value="{{ $r->slug }}" @selected($role === $r->slug)>{{ $r->name }}</option>
        @endforeach
    </select>
    <select name="status" aria-label="Filter by status">
        <option value="all">All statuses</option>
        <option value="active" @selected($status === 'active')>Active</option>
        <option value="inactive" @selected($status === 'inactive')>Deactivated</option>
    </select>
    <button class="btn bo" type="submit">Filter</button>
    @if ($canCreate)
        <a class="btn bp" href="{{ route('admin.users.create') }}">New user</a>
    @endif
</form>

@if ($users->isNotEmpty())
    @if ($canUpdate)
        <form id="users-bulk" method="post" action="{{ route('admin.users.bulk') }}">@csrf</form>
        <div class="bulkbar">
            <span class="sel">0 selected</span>
            <select name="action" form="users-bulk" aria-label="Bulk action">
                <option value="activate">Activate</option>
                <option value="deactivate">Deactivate</option>
                @if ($canDelete)<option value="delete">Delete</option>@endif
            </select>
            <button class="btn bp bs" type="submit" form="users-bulk" data-confirm="Confirm bulk action" disabled>Apply</button>
        </div>
    @endif

    <div class="tw">
        <table>
            <thead>
                <tr>
                    @if ($canUpdate)
                        <th style="width:2.5rem"><input type="checkbox" data-bulk-all aria-label="Select all users"></th>
                    @endif
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last sign-in</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        @if ($canUpdate)
                            <td><input type="checkbox" name="ids[]" value="{{ $user->id }}" data-bulk form="users-bulk" aria-label="Select {{ $user->name }}"></td>
                        @endif
                        <td>
                            <div class="ucell">
                                <span class="uav" aria-hidden="true">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                                <span>
                                    <b>{{ $user->name }}</b>
                                    <small>{{ $user->email }}</small>
                                </span>
                            </div>
                        </td>
                        <td>{{ $user->role?->name ?? 'No role' }}</td>
                        <td>
                            <span class="pill {{ $user->isActive() ? 'pub' : 'un' }}">
                                {{ $user->isActive() ? 'Active' : 'Deactivated' }}
                            </span>
                        </td>
                        <td>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>
                            <div class="dd rac">
                                <button class="kebab" type="button" data-act="rowmenu" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $user->name }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>
                                </button>
                                <div class="rdrop" role="menu" hidden>
                                    @if ($canUpdate)
                                        <a role="menuitem" href="{{ route('admin.users.edit', $user) }}">@include('admin.partials.action-icon', ['name' => 'edit'])Edit</a>
                                        <form method="post" action="{{ route('admin.users.toggle', $user) }}">
                                            @csrf
                                            <button type="submit" role="menuitem">@include('admin.partials.action-icon', ['name' => $user->isActive() ? 'deactivate' : 'activate']){{ $user->isActive() ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                    @endif
                                    @if ($canDelete)
                                        <form method="post" action="{{ route('admin.users.destroy', $user) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" role="menuitem" class="danger" data-confirm="Confirm delete">@include('admin.partials.action-icon', ['name' => 'delete'])Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('admin.partials.pagination', ['paginator' => $users])
@else
    <div class="card empty">
        @if ($q || $role !== 'all' || $status !== 'all')
            No users match this filter. Try clearing the search.
        @else
            No users yet.@if ($canCreate) Select &ldquo;New user&rdquo; to add one.@endif
        @endif
    </div>
@endif
@endsection
