{{-- 2. Carte personnelle. --}}
<section class="paper welcome" id="bienvenue" data-reveal="zoom">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Invitation personnelle pour') }}</p>
    <p class="guest script">{{ $guest->display_name }}</p>
    @include($theme->view('divider'))
    @if ($wedding->welcome_message)
        <p class="message">{{ $wedding->welcome_message }}</p>
    @endif
    <p class="sign script">{{ $couple }}</p>
</section>
