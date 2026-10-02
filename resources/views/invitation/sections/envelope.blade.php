{{-- L'enveloppe scellée, à ouvrir d'un geste. --}}
<div class="envelope-screen" data-envelope-screen>
    @include($theme->view('corner'), ['class' => 'corner--tl'])
    @include($theme->view('corner'), ['class' => 'corner--br'])

    <p class="woezo" lang="ee">Woezɔ&nbsp;!</p>
    <p class="for">Une invitation vous attend</p>
    <p class="guest-name script">Pour {{ $guest->display_name }}</p>

    <button type="button" class="envelope" data-envelope aria-label="Ouvrir l'invitation">
        <span class="env-back"></span>
        <span class="env-letter">
            <span class="script">{{ $couple }}</span>
            <small>{{ $date->format('d · m · Y') }}</small>
        </span>
        <span class="env-front"></span>
        <span class="env-flap"><span class="env-flap-inner"></span></span>
        <span class="env-seal">{{ $initials }}</span>
    </button>

    <p class="hint">Touchez l'enveloppe pour l'ouvrir</p>
</div>
