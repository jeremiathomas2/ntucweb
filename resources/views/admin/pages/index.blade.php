@extends('layouts.admin')

@section('title', 'Pages and menu – TUCASA CMS')

@section('content')
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Page</th>
                <th>Link</th>
                <th>Status</th>
                <th>In menu</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pages as $page)
                <tr>
                    <td><b>{{ $page->title }}</b></td>
                    <td><small>#{{ $page->slug }}</small></td>
                    <td><span class="pill {{ $page->isPublished() ? 'pub' : 'dr' }}">{{ $page->isPublished() ? 'Published' : 'Draft' }}</span></td>
                    <td>
                        <form method="post" action="{{ route('admin.pages.toggleNav', $page) }}">
                            @csrf
                            <label class="ck">
                                <input type="checkbox" name="nav" value="1" data-act="pnav" @checked($page->nav) aria-label="Show {{ $page->title }} in menu">
                            </label>
                        </form>
                    </td>
                    <td>
                        <div class="dd rac">
                            <button class="kebab" type="button" data-act="rowmenu" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $page->title }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>
                            </button>
                            <div class="rdrop" role="menu" hidden>
                                <form method="post" action="{{ route('admin.pages.move', [$page, 'up']) }}">
                                    @csrf
                                    <button type="submit" role="menuitem">@include('admin.partials.action-icon', ['name' => 'up'])Move up</button>
                                </form>
                                <form method="post" action="{{ route('admin.pages.move', [$page, 'down']) }}">
                                    @csrf
                                    <button type="submit" role="menuitem">@include('admin.partials.action-icon', ['name' => 'down'])Move down</button>
                                </form>
                                <form method="post" action="{{ route('admin.pages.toggleStatus', $page) }}">
                                    @csrf
                                    <button type="submit" role="menuitem">@include('admin.partials.action-icon', ['name' => $page->isPublished() ? 'unpublish' : 'publish']){{ $page->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $pages])
<p style="color:var(--muted)">Menu order follows this list. Use the actions menu to reorder pages.</p>
@endsection
