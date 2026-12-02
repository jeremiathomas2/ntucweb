@extends('layouts.app')

@section('title', 'About – TUCASA NTUC')

@section('content')
<section class="sec alt" id="about"><div class="wrap about">
<div><h2>A family of faith, serving with hope</h2>
<p>TUCASA NTUC unites congregations, schools and ministries in sharing the good news of Jesus Christ and caring for whole people: mind, body and spirit.</p>
<p>Whether you are new to the faith or have walked with us for years, you have a place here.</p>
<a class="btn btn-p" href="{{ route('contacts') }}">Find a church near you</a></div>
<div class="stats">
<div class="stat" style="background:var(--blue-d)"><b>120+</b>Congregations</div>
<div class="stat" style="background:var(--purple)"><b>35</b>Schools and clinics</div>
<div class="stat" style="background:var(--red-d)"><b>15k</b>Members</div>
<div class="stat" style="background:var(--purple-d)"><b>7</b>Ministries</div>
</div></div></section>
@endsection
