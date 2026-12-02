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
                        <div class="ra">
                            <form class="inl" method="post" action="{{ route('admin.pages.move', [$page, 'up']) }}">
                                @csrf
                                <button class="btn bo bs" type="submit" aria-label="Move up">&uarr;</button>
                            </form>
                            <form class="inl" method="post" action="{{ route('admin.pages.move', [$page, 'down']) }}">
                                @csrf
                                <button class="btn bo bs" type="submit" aria-label="Move down">&darr;</button>
                            </form>
                            <form class="inl" method="post" action="{{ route('admin.pages.toggleStatus', $page) }}">
                                @csrf
                                <button class="btn bo bs" type="submit">{{ $page->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p style="color:var(--muted)">Menu order follows this list. Use the arrows to reorder.</p>
@endsection
