{{--
    Gabarit « ciel » : un rideau de nuit étoilée. La lune porte les
    initiales ; au toucher, elle s'illumine et le rideau se lève.
--}}
<div class="envelope-screen open-ciel" data-envelope-screen>
    <span class="ciel-sky" aria-hidden="true"></span>

    <p class="woezo">{{ $greeting }}</p>
    <p class="for">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
    <p class="guest-name script">{{ __('Pour :name', ['name' => $guest->display_name]) }}</p>

    <button type="button" class="ciel-moon" data-envelope aria-label="{{ __('Ouvrir l\'invitation') }}">
        <span class="ciel-moon-halo" aria-hidden="true"></span>
        <span class="ciel-moon-disc"><span class="script">{{ $initials }}</span></span>
    </button>

    <p class="hint">{{ __('Touchez la lune pour entrer') }}</p>
</div>
