{{-- Après le mariage : le mot de remerciement des mariés. --}}
<section class="paper welcome thanks-card" id="merci" data-reveal="zoom">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Merci, :name', ['name' => $guest->display_name]) }}</p>
    <p class="guest script">{{ __('Merci du fond du cœur') }}</p>
    @include($theme->view('divider'))
    <p class="message">
        {{ $wedding->thank_you_message ?: __('Merci d\'avoir partagé avec nous ce jour inoubliable. Votre présence, vos sourires et vos prières resteront gravés dans nos cœurs.') }}
    </p>
    @if ($wedding->album_enabled)
        <a class="btn-primary" href="#album">{{ __('Revivre la fête en photos') }}</a>
    @endif
    <p class="sign script">{{ $couple }}</p>
</section>
