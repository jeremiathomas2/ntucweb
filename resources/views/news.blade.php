@extends('layouts.app')

@section('title', 'News – TUCASA NTUC')

@section('content')
<section class="sec" id="news"><div class="wrap">
<div class="head"><div><h2>Latest news</h2><p>What is happening across our territory.</p></div></div>
@if ($featured)
<div class="news">
<article class="feat"><span class="tag t-r" style="background:#fff">Featured</span><h3 style="font-size:1.8rem;margin-top:.8rem">{{ $featured->title }}</h3>@if ($featured->body)<p>{{ $featured->body }}</p>@endif<a href="{{ route('contacts') }}">Read the story</a></article>
<div class="list">
@forelse ($news as $item)
<article class="card"><span class="tag t-b">{{ $item->category }}</span><h3>{{ $item->title }}</h3><span class="meta">{{ $item->date?->format('j M Y') }}</span></article>
@empty
<p class="meta">More stories are on the way.</p>
@endforelse
</div></div>
@else
<p class="meta">No news yet. Please check back soon.</p>
@endif</div></section>
@endsection
