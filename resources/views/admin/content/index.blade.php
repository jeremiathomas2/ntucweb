@extends('layouts.admin')

@section('title', $meta['label'].' – TUCASA CMS')

@section('content')
@php($segment = $meta['segment'])
@php($bulkEnabled = $canPublish || $canDelete)
@php($exportQuery = array_filter(['q' => $q, 'status' => $status !== 'all' ? $status : null]))

<form class="tb" method="get" action="{{ route('admin.'.$segment.'.index') }}">
    <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search {{ strtolower($meta['label']) }}" aria-label="Search {{ $meta['label'] }}">
    <select id="flt" name="status" aria-label="Filter by status">
        <option value="all">All statuses</option>
        <option value="published" @selected($status === 'published')>Published</option>
        <option value="draft" @selected($status === 'draft')>Draft</option>
    </select>
    <button class="btn bo" type="submit">Search</button>
    <a class="btn bo" href="{{ route('admin.'.$segment.'.export', $exportQuery) }}" download>Export CSV</a>
    @if ($canCreate)
        <button class="btn bp" type="button"
            data-act="new"
            data-action="{{ route('admin.'.$segment.'.store') }}"
            data-field="{{ $meta['field'] }}"
            data-singular="{{ $meta['singular'] }}">New {{ $meta['singular'] }}</button>
    @endif
</form>

@if ($items->isNotEmpty())
    @if ($bulkEnabled)
        <form id="bulk-form" method="post" action="{{ route('admin.'.$segment.'.bulk') }}">@csrf</form>
        <div class="bulkbar">
            <span class="sel">0 selected</span>
            <select name="action" form="bulk-form" aria-label="Bulk action">
                @if ($canPublish)<option value="publish">Publish</option><option value="unpublish">Move to drafts</option>@endif
                @if ($canDelete)<option value="delete">Delete</option>@endif
            </select>
            <button class="btn bp bs" type="submit" form="bulk-form" data-confirm="Confirm bulk action" disabled>Apply</button>
        </div>
    @endif

    <div class="tw">
        <table>
            <thead>
                <tr>
                    @if ($bulkEnabled)
                        <th style="width:2.5rem"><input type="checkbox" data-bulk-all aria-label="Select all"></th>
                    @endif
                    <th>Title</th>
                    <th>{{ $meta['field'] }}</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        @if ($bulkEnabled)
                            <td><input type="checkbox" name="ids[]" value="{{ $item->id }}" data-bulk form="bulk-form" aria-label="Select {{ $item->title }}"></td>
                        @endif
                        <td>
                            <b>{{ $item->title }}</b>
                            <small>{{ $item->author }}{{ $item->featured ? ' · Featured' : '' }}</small>
                        </td>
                        <td>{{ $item->category }}</td>
                        <td>{{ optional($item->date)->format('M j, Y') }}</td>
                        <td><span class="pill {{ $item->isPublished() ? 'pub' : 'dr' }}">{{ $item->isPublished() ? 'Published' : 'Draft' }}</span></td>
                        <td>
                            <div class="dd rac">
                                <button class="kebab" type="button" data-act="rowmenu" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $item->title }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>
                                </button>
                                <div class="rdrop" role="menu" hidden>
                                    @if ($canUpdate)
                                        <button type="button" role="menuitem"
                                            data-act="edit"
                                            data-id="{{ $item->id }}"
                                            data-edit-url="{{ route('admin.'.$segment.'.edit', $item->id) }}"
                                            data-action="{{ route('admin.'.$segment.'.update', $item->id) }}"
                                            data-field="{{ $meta['field'] }}"
                                            data-singular="{{ $meta['singular'] }}">@include('admin.partials.action-icon', ['name' => 'edit'])Edit</button>
                                    @endif
                                    @if ($canPublish)
                                        <form method="post" action="{{ route('admin.'.$segment.'.toggle', $item->id) }}">
                                            @csrf
                                            <button type="submit" role="menuitem">@include('admin.partials.action-icon', ['name' => $item->isPublished() ? 'unpublish' : 'publish']){{ $item->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                                        </form>
                                    @endif
                                    @if ($canDelete)
                                        <form method="post" action="{{ route('admin.'.$segment.'.destroy', $item->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" role="menuitem" class="danger" data-confirm="Confirm">@include('admin.partials.action-icon', ['name' => 'delete'])Delete</button>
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

    @include('admin.partials.pagination', ['paginator' => $items])
@else
    <div class="card empty">
        @if ($q !== '' || $status !== 'all')
            No {{ strtolower($meta['label']) }} match this filter.
        @else
            Nothing here yet.@if ($canCreate) Select &ldquo;New {{ $meta['singular'] }}&rdquo; to add one.@endif
        @endif
    </div>
@endif
@endsection
