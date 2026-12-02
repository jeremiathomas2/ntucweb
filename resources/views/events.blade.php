@extends('layouts.app')

@section('title', 'Events – TUCASA NTUC')

@section('content')
<section class="sec" id="events"><div class="wrap">
<div class="head"><div><h2>Upcoming events</h2><p>Gatherings, trainings and celebrations near you.</p></div><a class="btn btn-o" href="{{ route('contacts') }}">Submit an event</a></div>
<div class="grid">
@forelse ($events as $event)
<article class="card"><span class="date" style="background:var(--blue-d)"><small>{{ $event->date?->format('M') }}</small><span>{{ $event->date?->format('d') }}</span></span><h3>{{ $event->title }}</h3><span class="meta">{{ $event->category }}@if ($event->date) &middot; {{ $event->date->format('j M Y') }}@endif</span>@if ($event->body)<p>{{ $event->body }}</p>@endif<a href="{{ route('contacts') }}">Register</a></article>
@empty
<p class="meta">No upcoming events yet. Please check back soon.</p>
@endforelse
</div></div></section>
@endsection
