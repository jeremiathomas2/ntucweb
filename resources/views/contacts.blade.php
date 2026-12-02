@extends('layouts.app')

@section('title', 'Contacts – TUCASA NTUC')

@section('content')
<section class="sec alt" id="contacts"><div class="wrap contact">
<div><h2>Contact us</h2><p>Questions, prayer requests or event ideas? Send a message and we will reply soon.</p>
@if ($settings['address'])<div class="ci"><i style="background:var(--blue-d)">A</i><div><b>Office</b><br>{{ $settings['address'] }}</div></div>@endif
@if ($settings['phone'])<div class="ci"><i style="background:var(--purple)">P</i><div><b>Phone</b><br>{{ $settings['phone'] }}</div></div>@endif
@if ($settings['email'])<div class="ci"><i style="background:var(--red-d)">E</i><div><b>Email</b><br>{{ $settings['email'] }}</div></div>@endif</div>
<form id="cf" method="POST" action="{{ route('contacts.store') }}">
@csrf
<label>Full name<input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="ferr">{{ $message }}</span>@enderror</label>
<label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<span class="ferr">{{ $message }}</span>@enderror</label>
<label>Message<textarea name="body" rows="4" required>{{ old('body') }}</textarea>@error('body')<span class="ferr">{{ $message }}</span>@enderror</label>
<button class="btn btn-p" type="submit" style="width:max-content">Send message</button>
@if (session('contact_status'))<div class="ok" id="ok" role="status" style="display:block">{{ session('contact_status') }}</div>@endif
</form>
</div></section>
<section class="sec" style="padding-top:0"><div class="wrap">
<iframe title="Njiro SDA location map" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d63724.189278585036!2d36.654328970032815!3d-3.4081561000000007!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x183705f894af1e4f%3A0xd833cea70e4c955!2sNjiro%20SDA!5e0!3m2!1sen!2stz!4v1796216629744!5m2!1sen!2stz" width="600" height="450" style="border:0;width:100%;height:450px;border-radius:20px;display:block" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
</div></section>
@endsection
