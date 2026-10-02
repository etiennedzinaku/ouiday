{{-- 3. Compte à rebours. --}}
<section class="countdown" data-reveal="up" aria-label="Compte à rebours">
    <p class="eyebrow">Le grand jour approche</p>
    <h2 class="section-title script">Plus que…</h2>
    <div class="rings" data-countdown="{{ $countdownTarget->toIso8601String() }}" @if ($past) hidden @endif>
        @foreach ([['days', 'Jours', $diff->days, 365], ['hours', 'Heures', $diff->h, 24], ['minutes', 'Minutes', $diff->i, 60], ['seconds', 'Secondes', $diff->s, 60]] as [$unit, $label, $value, $max])
            <div class="ring" style="--p: {{ $past ? 0 : min(1, $value / $max) }}">
                <svg viewBox="0 0 64 64" aria-hidden="true">
                    <circle class="track" cx="32" cy="32" r="28"/>
                    <circle class="value" cx="32" cy="32" r="28" pathLength="1" data-ring="{{ $unit }}" data-max="{{ $max }}"/>
                </svg>
                <span class="num" data-unit="{{ $unit }}">{{ $unit === 'days' ? $value : sprintf('%02d', $value) }}</span>
                <span class="lbl">{{ $label }}</span>
            </div>
        @endforeach
    </div>
    <p class="done script" data-countdown-done @unless ($past) hidden @endunless>C'est le grand jour&nbsp;!</p>
</section>
