{{--
    Gabarit « arcade » : une porte en arc brisé, ornée d'étoiles à huit
    branches. Au toucher, les deux battants s'ouvrent sur la lumière.
--}}
<div class="envelope-screen open-arcade" data-envelope-screen>
    <p class="arc-greeting">{{ $greeting }}</p>
    <p class="for">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
    <p class="guest-name script">{{ __('Pour :name', ['name' => $guest->display_name]) }}</p>

    <button type="button" class="arc-gate" data-envelope aria-label="{{ __('Ouvrir l\'invitation') }}">
        <span class="arc-light" aria-hidden="true"></span>
        <span class="arc-leaf arc-leaf--left" aria-hidden="true"></span>
        <span class="arc-leaf arc-leaf--right" aria-hidden="true"></span>
        <svg class="arc-outline" viewBox="0 0 300 440" preserveAspectRatio="none" fill="none" stroke="currentColor" aria-hidden="true">
            <path class="draw" pathLength="1" stroke-width="3" d="M3 440V172Q3 70 150 4Q297 70 297 172V440"/>
            <path class="draw" pathLength="1" stroke-width="1" d="M150 6V440"/>
        </svg>
        <span class="arc-knocker"><span>{{ $initials }}</span></span>
    </button>

    <p class="hint">{{ __('Touchez la porte pour entrer') }}</p>
</div>
