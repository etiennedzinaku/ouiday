{{--
    Gabarit « affiche » : un pagne plié en bandes. Au toucher, les bandes
    filent à gauche et à droite et l'affiche s'envole.
--}}
<div class="envelope-screen open-affiche" data-envelope-screen>
    <div class="aff-cloth" aria-hidden="true">
        @for ($row = 0; $row < 12; $row++)
            <span style="--i: {{ $row }}"></span>
        @endfor
    </div>

    <div class="aff-card">
        <p class="aff-greeting">{{ $greeting }}</p>
        <p class="for">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
        <p class="aff-guest fit" style="--len: {{ mb_strlen($guest->display_name) }}">{{ $guest->display_name }}</p>

        <button type="button" class="aff-open" data-envelope aria-label="{{ __('Ouvrir l\'invitation') }}">
            <span class="aff-open-initials">{{ $initials }}</span>
            <span>{{ __('Ouvrir') }}</span>
        </button>
    </div>

    <p class="hint">{{ __('Touchez pour dérouler le pagne') }}</p>
</div>
