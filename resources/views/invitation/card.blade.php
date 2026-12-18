{{--
    Invitation « carte et billet » (réception à part) : une carte sobre aux
    couleurs du thème, le mot des mariés, le programme, et le billet QR tout
    de suite. Pas d'enveloppe ni de question : l'invité est attendu d'office,
    il peut seulement prévenir qu'il ne viendra pas.
    Page autonome et très légère (CSS en ligne), pour les petits Android.
--}}
@php
    use App\Enums\RsvpStatus;

    $p = $wedding->theme->preview();
    $colors = $wedding->custom_colors ?? [];
    $bg = $colors['background'] ?? $p['bg'];
    $ink = $colors['accent'] ?? $p['fg'];
    $dark = str_starts_with($bg, 'linear') || \App\Support\ThemePalette::isDark(\App\Support\ThemePalette::hex($bg) ?? '#FFFFFF');
    $text = $dark ? '#FBF8F2' : '#2A221D';
    $muted = $dark ? 'rgba(251,248,242,.72)' : '#6B5E54';
    $declined = $guest->rsvp_status === RsvpStatus::Decline;
    $people = $guest->expected_people;
    $dateFormat = fn ($date) => app()->getLocale() === 'en' ? $date->translatedFormat('l, F j · g:i a') : ucfirst($date->translatedFormat('l j F · H\hi'));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ str_starts_with($bg, '#') ? $bg : '#1C1714' }}">
    <title>{{ $wedding->label ?: __('Invitation') }} · {{ $wedding->couple_names }}</title>
    <meta property="og:title" content="{{ __('Invitation personnelle pour :name', ['name' => $guest->display_name]) }}">
    <meta property="og:description" content="{{ $wedding->couple_names }} · {{ $wedding->label ?: __('Invitation') }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    @include('partials.favicons')
    @include('partials.fonts', ['set' => 'picker'])
    @include('partials.fonts', ['set' => 'brand'])
    <style>
        *{box-sizing:border-box;margin:0}
        body{min-height:100vh;padding:28px 18px 48px;background:{{ $bg }};color:{{ $text }};font-family:Manrope,system-ui,sans-serif;-webkit-font-smoothing:antialiased}
        .card{position:relative;max-width:440px;margin:0 auto;padding:46px 28px 34px;text-align:center;border-radius:28px;border:1px solid {{ $ink }}40;box-shadow:0 30px 70px -40px rgba(0,0,0,.55);overflow:hidden;animation:rise .9s cubic-bezier(.2,.7,.2,1) both}
        .card::before{content:'';position:absolute;inset:0 0 auto;height:8px;background:{{ $p['band'] }}}
        .frame{position:absolute;inset:12px;border:1px solid {{ $ink }}33;border-radius:20px;pointer-events:none}
        .eyebrow{font-size:.66rem;font-weight:600;letter-spacing:.3em;text-transform:uppercase;color:{{ $ink }}}
        .for{margin-top:14px;font-family:"Cormorant Garamond",Georgia,serif;font-style:italic;font-size:1.15rem;color:{{ $muted }}}
        .guest{margin-top:2px;font-family:"Cormorant Garamond",Georgia,serif;font-weight:600;font-size:1.9rem;line-height:1.15}
        .couple{margin-top:22px;font-family:{!! $p['font'] !!};font-size:3.1rem;line-height:1.05;color:{{ $ink }}}
        .rule{display:flex;align-items:center;gap:12px;margin:22px auto 0;max-width:180px;color:{{ $ink }}}
        .rule::before,.rule::after{content:'';flex:1;height:1px;background:{{ $ink }}66}
        .message{margin-top:20px;font-size:.98rem;line-height:1.65;color:{{ $muted }};white-space:pre-line}
        .events{margin-top:26px;display:grid;gap:12px}
        .event{padding:16px 18px;border-radius:18px;background:{{ $dark ? 'rgba(255,255,255,.06)' : 'rgba(255,255,255,.7)' }};border:1px solid {{ $ink }}26}
        .event-title{font-family:"Cormorant Garamond",Georgia,serif;font-size:1.5rem;color:{{ $text }}}
        .event-when{margin-top:2px;font-weight:600;font-size:.92rem;color:{{ $ink }}}
        .event-where{margin-top:4px;font-size:.88rem;color:{{ $muted }}}
        .event a{display:inline-block;margin-top:8px;font-size:.82rem;font-weight:600;color:{{ $ink }}}
        .ticket{margin-top:28px;padding:22px 20px 20px;border-radius:22px;background:#FFFFFF;color:#2A221D;box-shadow:0 18px 40px -28px rgba(0,0,0,.6)}
        .ticket .eyebrow{color:#9A7330}
        .qr{width:210px;max-width:72%;margin:14px auto 0;color:#1C1714}
        .qr svg{display:block;width:100%;height:auto}
        .seats{margin-top:12px;font-family:"Cormorant Garamond",Georgia,serif;font-size:1.4rem}
        .code{margin-top:4px;font-family:ui-monospace,Consolas,monospace;letter-spacing:.18em;font-size:.85rem;color:#6B5E54}
        .personal{margin-top:12px;font-size:.75rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#9A7330}
        .button{display:inline-flex;align-items:center;justify-content:center;gap:8px;margin-top:14px;padding:12px 20px;border-radius:999px;border:1px solid #2A221D22;background:#fff;color:#2A221D;font:600 .88rem Manrope,system-ui,sans-serif;text-decoration:none;cursor:pointer}
        .notice{margin-top:24px;padding:16px;border-radius:18px;border:1px dashed {{ $ink }}66;font-size:.92rem;line-height:1.55;color:{{ $muted }}}
        .decline{margin-top:22px;font-size:.82rem;color:{{ $muted }}}
        .decline button{background:none;border:0;padding:0;font:inherit;color:{{ $ink }};text-decoration:underline;text-underline-offset:3px;cursor:pointer}
        .saved{margin:0 auto 14px;max-width:440px;padding:12px 16px;border-radius:14px;background:#EEF5F0;color:#2F6446;font-size:.88rem;text-align:center}
        .brand{margin-top:26px;text-align:center;font-size:.72rem;letter-spacing:.12em;color:{{ $muted }}}
        .brand a{color:inherit}
        @keyframes rise{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
        @media (prefers-reduced-motion:reduce){.card{animation:none}}
    </style>
</head>
<body>
    @if ($justAnswered)
        <p class="saved" role="status">{{ $declined ? __('Les mariés sont prévenus. Merci de les avoir informés.') : __('C\'est noté : vous êtes attendu(e). À bientôt !') }}</p>
    @endif

    <main class="card">
        <span class="frame" aria-hidden="true"></span>

        <p class="eyebrow">{{ $wedding->label ?: __('Invitation') }}</p>
        <p class="for">{{ __('Pour') }}</p>
        <p class="guest">{{ $guest->display_name }}</p>

        <p class="couple">{{ $wedding->couple_names }}</p>
        <div class="rule" aria-hidden="true">&#9670;</div>

        @if ($isOver)
            <p class="message">{{ $wedding->thank_you_message ?: __('Merci d\'avoir partagé ce moment avec nous.') }}</p>
        @elseif ($wedding->welcome_message)
            <p class="message">{{ $wedding->welcome_message }}</p>
        @endif

        @if ($guest->events->isNotEmpty() && ! $isOver)
            <div class="events">
                @foreach ($guest->events as $event)
                    <div class="event">
                        <p class="event-title">{{ $event->title }}</p>
                        <p class="event-when">{{ $dateFormat($event->starts_at) }}</p>
                        <p class="event-where">{{ $event->venue_name }}@if ($event->address) · {{ $event->address }}@endif</p>
                        @if ($event->google_maps_url)
                            <a href="{{ $event->google_maps_url }}" target="_blank" rel="noopener">{{ __('Voir l\'itinéraire') }} →</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($ticketQr)
            <section class="ticket" aria-label="{{ __('Billet d\'entrée') }}">
                <p class="eyebrow">{{ __('Votre billet d\'entrée') }}</p>
                <div class="qr">{!! $ticketQr !!}</div>
                <p class="seats">{{ trans_choice(':count personne|:count personnes', $people, ['count' => $people]) }}@if ($guest->table_name) · {{ $guest->table_label }}@endif</p>
                <p class="code">{{ $guest->checkin_code_formatted }}</p>
                <p class="personal">{{ __('Billet personnel · ne pas transférer') }}</p>
                <a class="button" href="{{ route('invitation.ticket', $guest->token) }}">{{ __('Télécharger mon billet (PDF)') }}</a>
            </section>

            <form class="decline" method="POST" action="{{ route('invitation.respond', $guest->token) }}">
                @csrf
                <input type="hidden" name="rsvp_status" value="decline">
                {{ __('Vous ne pourrez pas venir ?') }} <button>{{ __('Prévenir les mariés') }}</button>
            </form>
        @elseif ($declined && ! $isOver)
            <div class="notice">
                {{ __('Vous avez indiqué que vous ne pourrez pas venir. Si vos plans changent, dites-le ici.') }}
                <form method="POST" action="{{ route('invitation.respond', $guest->token) }}">
                    @csrf
                    <input type="hidden" name="rsvp_status" value="confirme">
                    <input type="hidden" name="companions_count" value="{{ $guest->max_companions }}">
                    <button class="button">{{ __('Finalement, je viendrai') }}</button>
                </form>
            </div>
        @endif
    </main>

    <p class="brand">{{ __('Invitation') }} · <a href="{{ url('/') }}">OuiDay</a></p>
@if ($preview ?? false)
    {{-- Aperçu (invité fictif) : les boutons ne mènent nulle part, on l'explique. --}}
    <div data-preview-note hidden style="position:fixed;left:50%;bottom:24px;transform:translateX(-50%);max-width:min(92vw,420px);padding:14px 20px;border-radius:16px;background:#1f1a17;color:#fbf8f3;font:500 .9rem/1.45 system-ui,sans-serif;text-align:center;box-shadow:0 12px 32px rgba(0,0,0,.25);z-index:50">
        Aperçu : ce bouton est inactif ici. Pour chaque invité, il fonctionne sur sa propre carte.
    </div>
    <script>
        (() => {
            const note = document.querySelector('[data-preview-note]');
            let timer;
            const show = (event) => { event.preventDefault(); note.hidden = false; clearTimeout(timer); timer = setTimeout(() => note.hidden = true, 3500); };
            document.querySelectorAll('form').forEach((form) => form.addEventListener('submit', show));
            document.querySelectorAll('a[href*="APERCU"]').forEach((link) => link.addEventListener('click', show));
        })();
    </script>
@endif
</body>
</html>
