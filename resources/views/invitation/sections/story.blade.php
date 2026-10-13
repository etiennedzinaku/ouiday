{{-- 5. Notre histoire. --}}
@if (filled($wedding->love_story))
    <section class="story">
        <div class="section-head" data-reveal="up">
            <p class="eyebrow">{{ __('Il était une fois') }}</p>
            <h2 class="section-title script">{{ __('Notre histoire') }}</h2>
            @include($theme->view('divider'))
        </div>
        <div class="story-text">
            @foreach (preg_split('/\R{2,}/', trim($wedding->love_story)) as $paragraph)
                <p data-reveal="blur">{{ $paragraph }}</p>
            @endforeach
        </div>
    </section>
@endif
