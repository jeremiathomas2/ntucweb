@extends('layouts.app')

@section('title', 'TUCASA NTUC – Web')

@section('content')
<section class="hero" id="home"><div class="wrap">
<div>
<span class="pill"><i></i>@if ($upcomingEvent)Next: {{ $upcomingEvent->title }}@else Welcome to {{ $settings['name'] }}@endif</span>
<h1>{{ $settings['hero'] }}</h1>
<p class="lead">Welcome to {{ $settings['name'] }}. Join worship, serve your community, and grow in faith with us.</p>
<div class="cta"><a class="btn btn-p" href="{{ route('events') }}">See upcoming events</a><a class="btn btn-o" href="{{ route('about') }}">Learn about us</a></div>
</div>
<canvas id="globe" role="img" aria-label="Interactive globe of the world. Move the cursor to steer it, or drag to spin."></canvas>
</div></section>

<section class="sub"><div class="wrap">
<div class="slides" id="slides" aria-roledescription="carousel" aria-label="Highlights">
<div class="slide s1 on"><svg viewBox="0 0 800 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="650" cy="80" r="140" fill="#fff" opacity=".18"/><circle cx="560" cy="250" r="90" fill="#7b4a98" opacity=".35"/><path d="M0 260C150 200 300 290 480 230S720 210 800 250V300H0z" fill="#fff" opacity=".22"/></svg><div><h3>Worship together every Sabbath</h3><p>Sabbath School, divine service and youth programs for every age.</p></div></div>
<div class="slide s2"><svg viewBox="0 0 800 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="150" cy="60" r="120" fill="#3eade9" opacity=".35"/><rect x="560" y="40" width="170" height="170" rx="40" fill="#e53a3b" opacity=".3" transform="rotate(18 645 125)"/><path d="M0 280C200 230 380 270 560 220S740 240 800 230V300H0z" fill="#fff" opacity=".16"/></svg><div><h3>Youth and young adults</h3><p>Leadership training, music, mission trips and fellowship.</p></div></div>
<div class="slide s3"><svg viewBox="0 0 800 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="700" cy="220" r="150" fill="#fff" opacity=".15"/><circle cx="120" cy="90" r="70" fill="#3eade9" opacity=".4"/><path d="M0 250C180 290 320 200 520 240S720 250 800 220V300H0z" fill="#fff" opacity=".2"/></svg><div><h3>Serving our communities</h3><p>Health outreach, education and relief where it is needed most.</p></div></div>
<div class="ctl"><div class="dots" id="dots"><b class="on"></b><b></b><b></b></div><button id="prev" aria-label="Previous slide">&lsaquo;</button><button id="next" aria-label="Next slide">&rsaquo;</button></div>
</div></div></section>
@endsection
