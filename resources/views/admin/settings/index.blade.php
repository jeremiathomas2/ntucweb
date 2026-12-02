@extends('layouts.admin')

@section('title', 'Site settings – TUCASA CMS')

@section('content')
<form class="fs card" method="post" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PUT')

    <label>Site name<input name="name" value="{{ old('name', $settings['name']) }}" required></label>
    <label>Tagline<input name="tagline" value="{{ old('tagline', $settings['tagline']) }}"></label>
    <label>Home page headline<input name="hero" value="{{ old('hero', $settings['hero']) }}"></label>
    <label>Top bar verse<input name="verse" value="{{ old('verse', $settings['verse']) }}"></label>

    <div class="r2">
        <label>Phone<input name="phone" value="{{ old('phone', $settings['phone']) }}"></label>
        <label>Email<input name="email" type="email" value="{{ old('email', $settings['email']) }}"></label>
    </div>

    <label>Address<input name="address" value="{{ old('address', $settings['address']) }}"></label>

    <div class="r2">
        <label>Facebook link<input name="facebook" type="url" value="{{ old('facebook', $settings['facebook']) }}"></label>
        <label>YouTube link<input name="youtube" type="url" value="{{ old('youtube', $settings['youtube']) }}"></label>
    </div>

    <label>Instagram link<input name="instagram" type="url" value="{{ old('instagram', $settings['instagram']) }}"></label>

    <div class="ft" style="justify-content:flex-start">
        <button class="btn bp" type="submit">Save settings</button>
        <button class="btn bo" type="button" data-act="export" data-url="{{ route('admin.settings.export') }}">Export data</button>
    </div>
</form>

<div class="ft" style="justify-content:flex-start;margin-top:.9rem">
    <form class="inl" method="post" action="{{ route('admin.settings.reset') }}">
        @csrf
        <button class="btn bo" type="submit" data-confirm="Confirm reset">Reset demo data</button>
    </form>
</div>
@endsection
