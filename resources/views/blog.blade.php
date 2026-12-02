@extends('layouts.app')

@section('title', 'Blog – TUCASA NTUC')

@section('content')
<section class="sec" id="blog"><div class="wrap">
<div class="head"><div><h2>From the blog</h2><p>Stories and voices from our members.</p></div></div>
<div class="grid">
@forelse ($posts as $post)
<article class="card"><h3>{{ $post->title }}</h3><span class="meta">By {{ $post->author }}@if ($post->date) &middot; {{ $post->date->format('j M Y') }}@endif</span>@if ($post->body)<p>{{ $post->body }}</p>@endif</article>
@empty
<p class="meta">No blog posts yet. Please check back soon.</p>
@endforelse
</div></div></section>
@endsection
