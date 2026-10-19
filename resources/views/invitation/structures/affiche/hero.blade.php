{{--
    Gabarit « affiche » : l'annonce comme une affiche de fête. Prénoms en
    très grandes lettres, soleil et bande de pagne en travers, date en
    pastille collée de biais.
--}}
<header class="hero hero--affiche" data-reveal="hero">
    <span class="aff-sun" aria-hidden="true"></span>
    <span class="aff-moon" aria-hidden="true"></span>
    <span class="aff-strip" aria-hidden="true"></span>

    <div class="aff-poster hero-lines">
        @if ($isOver)
            <p class="aff-tag">{{ __('Merci d\'avoir été là') }}</p>
        @elseif ($wedding->families_line)
            <p class="aff-tag">{{ __('Les familles') }} {{ $wedding->families_line }}</p>
        @else
            <p class="aff-tag">{{ __('On se marie !') }}</p>
        @endif

        <h1 class="aff-names">
            <span class="name fit" style="--len: {{ mb_strlen($wedding->groom_name) }}">{{ $wedding->groom_name }}</span>
            <span class="amp script">&amp;</span>
            <span class="name fit" style="--len: {{ mb_strlen($wedding->bride_name) }}">{{ $wedding->bride_name }}</span>
        </h1>

        <p class="aff-sticker" aria-label="{{ $dateLong }}">
            <strong>{{ $date->format('j') }}</strong>
            <span>{{ rtrim($date->translatedFormat('M'), '.') }}</span>
            <span>{{ $date->format('Y') }}</span>
        </p>
        @if ($hijriDate)<p class="hijri">{{ $hijriDate }}</p>@endif

        <p class="aff-when">{{ $isOver ? __('Merci du fond du cœur') : ($wedding->families_line ? __('ont l\'honneur et la joie de vous convier au mariage de leurs enfants') : __('ont la joie de vous convier à leur mariage')) }}</p>
        @if ($wedding->city)
            <p class="place">{{ $wedding->city }}</p>
        @endif
    </div>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </a>
</header>
