{{-- Billet d'entrée (invités confirmés). --}}
@if ($ticketQr)
    <section class="paper ticket" id="billet" data-reveal="zoom">
        <div class="band"></div>
        <p class="eyebrow">{{ __('Votre billet d\'entrée') }}</p>
        <h2>{{ __('À présenter à l\'accueil') }}</h2>
        @include($theme->view('divider'))

        <div class="ticket-qr" aria-label="{{ __('QR code d\'entrée') }}">{!! $ticketQr !!}</div>
        <p class="ticket-code">{{ $guest->checkin_code_formatted }}</p>
        <p class="ticket-people">
            {{ __('Valable pour') }} <strong>{{ trans_choice(':count personne|:count personnes', $guest->expected_people, ['count' => $guest->expected_people]) }}</strong>
            @if ($guest->table_name) · <span style="white-space:nowrap">{{ __('Table') }} {{ $guest->table_name }}</span> @endif
        </p>
        @if ($seatingTable?->location_hint)
            <p class="ticket-hint">{{ $seatingTable->location_hint }}</p>
        @endif

        {{-- Le QR ne sert qu'une fois : transféré, il ferait refuser l'entrée au véritable invité. --}}
        <p class="ticket-personal">{{ __('Billet personnel · ne pas transférer') }}</p>

        <a class="btn-primary" href="{{ route('invitation.ticket', $guest->token) }}">
            {{ __('Télécharger mon invitation (PDF)') }}
        </a>
        <p class="ticket-hint">{{ __('Une capture d\'écran de ce QR code suffit aussi. Il ne fonctionne qu\'une seule fois à l\'entrée : ne le partagez pas.') }}</p>
    </section>
@endif
