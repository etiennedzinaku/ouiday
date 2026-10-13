{{--
    3. Compte à rebours : tuiles bordées d'or dont les chiffres défilent
    comme un compteur, seconde qui pulse, et la date gravée en dessous.
--}}
<section class="countdown" data-reveal="up" aria-label="{{ __('Compte à rebours') }}">
    <p class="eyebrow">{{ __('Le grand jour approche') }}</p>
    <h2 class="section-title script">{{ __('Plus que…') }}</h2>

    <div class="cd" data-countdown="{{ $countdownTarget->toIso8601String() }}" @if ($past) hidden @endif>
        @foreach ([['days', __('Jours'), $diff->days], ['hours', __('Heures'), $diff->h], ['minutes', __('Minutes'), $diff->i], ['seconds', __('Secondes'), $diff->s]] as [$unit, $label, $value])
            <div class="cd-unit cd-unit--{{ $unit }}" style="--delay: {{ $loop->index * .12 }}s">
                <div class="cd-tile">
                    <span class="cd-num" data-unit="{{ $unit }}">{{ $past ? '0' : ($unit === 'days' ? $value : sprintf('%02d', $value)) }}</span>
                </div>
                <span class="cd-lbl">{{ $label }}</span>
            </div>
        @endforeach
    </div>

    {{-- La date, gravée entre deux filets. --}}
    <p class="cd-date" aria-label="{{ $dateLong }}">
        <span>{{ $date->format('d') }}</span><i aria-hidden="true"></i><span>{{ $date->format('m') }}</span><i aria-hidden="true"></i><span>{{ $date->format('Y') }}</span>
    </p>

    <p class="done script" data-countdown-done @unless ($past) hidden @endunless>{{ __('C\'est le grand jour !') }}</p>
</section>
