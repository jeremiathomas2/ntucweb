@extends('layouts.app')

@section('title', 'Articles – TUCASA NTUC')

@section('content')
<section class="sec alt" id="articles"><div class="wrap">
<div class="head"><div><h2>Articles</h2><p>Study, reflection and guidance for daily life.</p></div></div>
<div class="grid">
@forelse ($articles as $article)
<article class="card"><span class="tag t-p">{{ $article->category }}</span><h3>{{ $article->title }}</h3>@if ($article->body)<p>{{ $article->body }}</p>@endif<span class="meta">{{ $article->date?->format('j M Y') }}</span></article>
@empty
<p class="meta">No articles yet. Please check back soon.</p>
@endforelse
</div></div></section>
@endsection
