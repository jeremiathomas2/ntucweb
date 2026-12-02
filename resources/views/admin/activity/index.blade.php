@extends('layouts.admin')

@section('title', 'Audit log – TUCASA CMS')

@section('content')
@php
    $exportQuery = array_filter([
        'q' => $q,
        'type' => $type !== 'all' ? $type : null,
        'user' => $userId,
        'from' => $from,
        'to' => $to,
    ], fn ($v) => $v !== null && $v !== '');
    $pill = ['info' => 'dr', 'success' => 'pub', 'warning' => 'dr', 'danger' => 'un'];
@endphp

<div class="sum">
    <div class="chip"><b>{{ $stats['total'] }}</b><small>Total entries</small></div>
    <div class="chip"><b>{{ $stats['today'] }}</b><small>Today</small></div>
    <div class="chip"><b>{{ $stats['week'] }}</b><small>Last 7 days</small></div>
    <div class="chip"><b>{{ $stats['actors'] }}</b><small>Active users</small></div>
</div>

<form class="tb" method="get" action="{{ route('admin.activity.index') }}">
    <input type="search" name="q" value="{{ $q }}" placeholder="Search activity" aria-label="Search activity">
    <select name="type" aria-label="Filter by type">
        <option value="all">All types</option>
        @foreach ($types as $t)
            <option value="{{ $t }}" @selected($type === $t)>{{ ucfirst($t) }}</option>
        @endforeach
    </select>
    <select name="user" aria-label="Filter by user">
        <option value="">All users</option>
        @foreach ($users as $u)
            <option value="{{ $u->id }}" @selected((int) $userId === $u->id)>{{ $u->name }}</option>
        @endforeach
    </select>
    <input type="date" name="from" value="{{ $from }}" aria-label="From date">
    <input type="date" name="to" value="{{ $to }}" aria-label="To date">
    <button class="btn bo" type="submit">Filter</button>
    <a class="btn bp" href="{{ route('admin.activity.export', $exportQuery) }}" download>Export CSV</a>
</form>

@if ($entries->isNotEmpty())
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>Type</th>
                    <th>Actor</th>
                    <th>Activity</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>
                            <b>{{ $entry->created_at->isoFormat('MMM D, HH:mm') }}</b>
                            <small>{{ $entry->created_at->diffForHumans() }}</small>
                        </td>
                        <td><span class="pill {{ $pill[$entry->type] ?? 'dr' }}">{{ ucfirst($entry->type) }}</span></td>
                        <td>{{ $entry->user?->name ?? 'System' }}</td>
                        <td>
                            {{ $entry->message }}
                            @if ($entry->subject)<small>{{ $entry->subject }}</small>@endif
                        </td>
                        <td><small>{{ $entry->ip ?? '—' }}</small></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('admin.partials.pagination', ['paginator' => $entries])
@else
    <div class="card empty">No activity recorded for this filter yet.</div>
@endif
@endsection
