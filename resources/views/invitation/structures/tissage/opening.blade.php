{{--
    Gabarit « tissage » : deux pans de tissu tissé fermés par un sceau en
    losange. Au toucher, le sceau saute et les pans s'écartent.
--}}
<div class="envelope-screen open-tissage" data-envelope-screen>
    <span class="tis-panel tis-panel--left" aria-hidden="true"></span>
    <span class="tis-panel tis-panel--right" aria-hidden="true"></span>

    <div class="tis-label">
        <p class="woezo">{{ $greeting }}</p>
        <p class="for">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
        <p class="tis-guest">{{ __('Pour :name', ['name' => $guest->display_name]) }}</p>
    </div>

    <button type="button" class="tis-seal" data-envelope aria-label="{{ __('Ouvrir l\'invitation') }}">
        <span>{{ $initials }}</span>
    </button>

    <p class="hint">{{ __('Touchez le sceau pour ouvrir') }}</p>
</div>
