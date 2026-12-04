{{-- 2. Carte personnelle. --}}
<section class="paper welcome" id="bienvenue" data-reveal="zoom">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Invitation personnelle pour') }}</p>
    <p class="guest script">{{ $guest->display_name }}</p>
    @include($theme->view('divider'))
    @if ($wedding->blessing_text)
        <figure class="blessing">
            <blockquote>{{ $wedding->blessing_text }}</blockquote>
            @if ($wedding->blessing_source)
                <figcaption>{{ $wedding->blessing_source }}</figcaption>
            @endif
        </figure>
    @endif
    @if ($wedding->welcome_message)
        <p class="message">{{ $wedding->welcome_message }}</p>
    @endif
    <p class="sign script">{{ $couple }}</p>
    @include('invitation.partials.quiz-teaser', ['title' => __('Pensez-vous bien les connaître ?')])
</section>
