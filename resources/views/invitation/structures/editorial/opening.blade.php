{{--
    Gabarit « éditorial » : pas d'enveloppe. Une couverture de magazine,
    texte aligné à gauche ; au toucher, la page apparaît en fondu.
--}}
<div class="envelope-screen open-editorial" data-envelope-screen>
    <div class="ed-cover">
        <p class="ed-masthead"><span>{{ $initials }}</span><span>{{ $date->format('d.m.Y') }}</span></p>

        <div class="ed-cover-body">
            <p class="ed-kicker">{{ $greeting }}</p>
            <p class="ed-cover-title">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
            <p class="ed-cover-guest">{{ __('Pour :name', ['name' => $guest->display_name]) }}</p>

            <button type="button" class="ed-open" data-envelope>
                {{ __('Ouvrir l\'invitation') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M4 12h15m-5-5 5 5-5 5"/></svg>
            </button>
        </div>
    </div>
</div>
