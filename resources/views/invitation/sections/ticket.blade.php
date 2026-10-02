{{-- Billet d'entrée (invités confirmés). --}}
@if ($ticketQr)
    <section class="paper ticket" id="billet" data-reveal="zoom">
        <div class="band"></div>
        <p class="eyebrow">Votre billet d'entrée</p>
        <h2>À présenter à l'accueil</h2>
        @include($theme->view('divider'))

        <div class="ticket-qr" aria-label="QR code d'entrée">{!! $ticketQr !!}</div>
        <p class="ticket-code">{{ $guest->checkin_code_formatted }}</p>
        <p class="ticket-people">
            Valable pour <strong>{{ $guest->expected_people }} personne{{ $guest->expected_people > 1 ? 's' : '' }}</strong>
            @if ($guest->table_name) · <span style="white-space:nowrap">{{ $guest->table_name }}</span> @endif
        </p>

        <a class="btn-primary" href="{{ route('invitation.ticket', $guest->token) }}">
            Télécharger mon invitation (PDF)
        </a>
        <p class="ticket-hint">Une capture d'écran de ce QR code suffit aussi. Il ne fonctionne qu'une seule fois à l'entrée.</p>
    </section>
@endif
