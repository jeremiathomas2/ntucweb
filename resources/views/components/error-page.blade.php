@props(['code' => '500', 'title' => 'Something went wrong', 'message' => '', 'icon' => 'fi-rr-exclamation', 'image' => null])

<section class="sec">
    <div class="wrap err">
        @if ($image)
            <figure class="err-fig">
                <img src="{{ Vite::asset($image) }}" alt="{{ $title }} illustration" loading="lazy">
                <span class="err-badge" aria-hidden="true"><i class="fi {{ $icon }}"></i></span>
            </figure>
        @else
            <span class="err-badge" aria-hidden="true"><i class="fi {{ $icon }}"></i></span>
        @endif
        <span class="err-code">{{ $code }}</span>
        <h1>{{ $title }}</h1>
        <p class="err-msg">{{ $message }}</p>
        <div class="cta">
            <a class="btn btn-p" href="{{ route('home') }}">Back to home</a>
            <a class="btn btn-o" href="{{ route('contacts') }}">Contact us</a>
        </div>
        <p class="err-credit">Icons by <a href="https://www.flaticon.com/uicons" target="_blank" rel="noopener">Flaticon</a></p>
    </div>
</section>
