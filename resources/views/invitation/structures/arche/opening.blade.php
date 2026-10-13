{{-- L'enveloppe scellée, à ouvrir d'un geste. Le mot d'accueil en langue locale est choisi par les mariés. --}}
<div class="envelope-screen" data-envelope-screen>
    @include($theme->view('corner'), ['class' => 'corner--tl'])
    @include($theme->view('corner'), ['class' => 'corner--br'])

    <p class="woezo">{{ $greeting }}</p>
    <p class="for">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
    <p class="guest-name script">{{ __('Pour :name', ['name' => $guest->display_name]) }}</p>

    <button type="button" class="envelope" data-envelope aria-label="{{ __('Ouvrir l\'invitation') }}">
        <span class="env-back"></span>
        <span class="env-letter">
            <span class="script">{{ $couple }}</span>
            <small>{{ $date->format('d · m · Y') }}</small>
        </span>
        <span class="env-front"></span>
        <span class="env-flap"><span class="env-flap-inner"></span></span>
        <span class="env-seal">{{ $initials }}</span>
    </button>

    <p class="hint">{{ __('Touchez l\'enveloppe pour l\'ouvrir') }}</p>
</div>
