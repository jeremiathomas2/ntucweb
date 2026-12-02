@extends('layouts.admin')

@section('title', 'Media library – TUCASA CMS')

@section('content')
<div class="tb">
    <form method="post" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="btn bp" style="cursor:pointer">
            Upload image
            <input type="file" name="image" accept="image/*" data-act="upload" style="display:none">
        </label>
    </form>
    <span style="color:var(--muted)">PNG, JPG or WebP up to 400 KB each.</span>
</div>

@if ($items->isNotEmpty())
    <div class="mg">
        @foreach ($items as $item)
            <figure>
                <img src="{{ asset('storage/'.$item->path) }}" alt="{{ $item->name }}">
                <figcaption>
                    <span title="{{ $item->name }}">{{ $item->name }}</span>
                    <form class="inl" method="post" action="{{ route('admin.media.destroy', $item) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn bo bs" type="submit" data-confirm="Sure?">Delete</button>
                    </form>
                </figcaption>
            </figure>
        @endforeach
    </div>
@else
    <div class="card empty">The library is empty. Upload photos for events, news and articles.</div>
@endif
@endsection
