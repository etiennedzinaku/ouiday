{{--
    Invitation PDF (A5) d'un invité confirmé, avec son billet d'entrée.
    Rendu par dompdf : CSS volontairement simple (tableaux, positions absolues),
    polices locales chargées depuis resources/fonts/pdf.
--}}
@php
    $f = $style['fonts'];
    // Nom de famille unique par fichier : dompdf met les polices en cache par nom,
    // des noms communs à tous les thèmes mélangeraient leurs polices.
    [$T, $S, $B, $I] = array_map(
        fn (string $k) => 'OD-'.pathinfo($f[$k][1], PATHINFO_FILENAME),
        ['title', 'script', 'body', 'italic'],
    );
    $people = $guest->expected_people;
    $date = $wedding->wedding_date;
    $isEnglish = app()->getLocale() === 'en';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Invitation · {{ $wedding->couple_names }} · {{ $guest->display_name }}</title>
    <style>
        @font-face { font-family: '{{ $T }}'; src: url('{{ $fontPath }}/{{ $f['title'][1] }}') format('truetype'); }
        @font-face { font-family: '{{ $S }}'; src: url('{{ $fontPath }}/{{ $f['script'][1] }}') format('truetype'); }
        @font-face { font-family: '{{ $B }}'; src: url('{{ $fontPath }}/{{ $f['body'][1] }}') format('truetype'); }
        @font-face { font-family: '{{ $I }}'; src: url('{{ $fontPath }}/{{ $f['italic'][1] }}') format('truetype'); }

        @page { margin: 0; }
        * { margin: 0; padding: 0; }
        body { background: {{ $style['bg'] }}; color: {{ $style['on_bg'] }}; font-family: '{{ $B }}', serif; font-size: 10.5pt; }

        /* Double cadre doré */
        .frame { position: absolute; top: 9mm; left: 9mm; right: 9mm; bottom: 9mm; border: 1pt solid {{ $style['accent'] }}; }
        .frame-inner { position: absolute; top: 11mm; left: 11mm; right: 11mm; bottom: 11mm; border: .5pt solid {{ $style['accent'] }}; }

        /* Bande de signature du thème (haut et bas) */
        .band { position: absolute; left: 0; right: 0; height: 4mm; }
        .band table { width: 100%; height: 4mm; border-collapse: collapse; }
        .band td { height: 4mm; }
        .band-top { top: 0; }
        .band-bottom { bottom: 0; }

        .page { position: absolute; top: 15mm; left: 17mm; right: 17mm; text-align: center; }
        .eyebrow { font-family: '{{ $T }}'; font-size: 7pt; letter-spacing: 2.4pt; text-transform: uppercase; color: {{ $style['accent'] }}; }
        .guest { margin-top: 1mm; font-family: '{{ $S }}'; font-size: 22pt; line-height: 1.05; color: {{ $style['title'] }}; }
        .families { margin-top: 3mm; font-family: '{{ $T }}'; font-size: 9pt; letter-spacing: 1.4pt; }
        .intro { margin-top: 1.5mm; font-family: '{{ $I }}'; font-size: 9pt; color: {{ $style['muted'] }}; }
        .names { margin-top: 2mm; font-family: '{{ $S }}'; font-size: 30pt; line-height: 1; color: {{ $style['title'] }}; }
        .rule { margin: 3mm auto; width: 40mm; border-top: .6pt solid {{ $style['accent'] }}; }
        .date { font-family: '{{ $T }}'; font-size: 11pt; letter-spacing: .8pt; }
        .place { margin-top: 1mm; font-size: 7.5pt; letter-spacing: 2.4pt; text-transform: uppercase; color: {{ $style['muted'] }}; }

        /* Billet : QR code sur papier, pour une lecture fiable */
        .ticket { margin: 4mm auto 0; width: 104mm; background: {{ $style['paper'] }}; color: {{ $style['ink'] }}; border-radius: 3mm; }
        .ticket td { vertical-align: middle; }
        .qr { width: 34mm; padding: 3mm 0 3mm 3mm; }
        .qr img { width: 32mm; height: 32mm; }
        .ticket-info { padding: 3mm 5mm 3mm 4mm; text-align: left; }
        .ticket-title { font-family: '{{ $T }}'; font-size: 7pt; letter-spacing: 2pt; text-transform: uppercase; color: {{ $style['accent_dark'] }}; }
        .people { margin-top: 1.5mm; font-family: '{{ $T }}'; font-size: 14pt; color: {{ $style['ink'] }}; }
        .table-name { margin-top: 1mm; font-size: 9.5pt; color: {{ $style['ink_soft'] }}; }
        .code { margin-top: 3mm; font-family: '{{ $T }}'; font-size: 9pt; letter-spacing: 1.6pt; color: {{ $style['ink'] }}; }
        .hint { margin-top: 1mm; font-family: '{{ $I }}'; font-size: 7.5pt; color: {{ $style['ink_soft'] }}; }

        /* Programme de l'invité */
        .program { margin: 4mm auto 0; width: 104mm; border-collapse: collapse; }
        .program td { padding: 1.1mm 0; border-bottom: .4pt solid {{ $style['accent'] }}; font-size: 8.5pt; text-align: left; vertical-align: top; }
        .program .when { width: 34mm; font-family: '{{ $T }}'; font-size: 7.5pt; letter-spacing: .6pt; color: {{ $style['accent'] }}; }
        .program .what strong { font-weight: normal; font-family: '{{ $T }}'; font-size: 8.5pt; }
        .program .venue { color: {{ $style['muted'] }}; font-size: 8pt; }

        .footer { position: absolute; bottom: 13.5mm; left: 17mm; right: 17mm; text-align: center; font-size: 7pt; color: {{ $style['muted'] }}; }
        .footer .sign { font-family: '{{ $S }}'; font-size: 16pt; color: {{ $style['title'] }}; }
    </style>
</head>
<body>
    <div class="band band-top">
        <table><tr>@for ($i = 0; $i < 36; $i++)<td style="background: {{ $style['band'][$i % count($style['band'])] }}"></td>@endfor</tr></table>
    </div>
    <div class="frame"></div>
    <div class="frame-inner"></div>

    <div class="page">
        <p class="eyebrow">{{ __('Invitation personnelle pour') }}</p>
        <p class="guest">{{ $guest->display_name }}</p>

        @if ($wedding->families_line)
            <p class="families">{{ mb_strtoupper(__('Les familles')) }} {{ $wedding->families_line }}</p>
            <p class="intro">{{ __('ont l\'honneur et la joie de vous convier au mariage de leurs enfants') }}</p>
        @endif

        <p class="names">{{ $wedding->couple_names }}</p>
        <div class="rule"></div>
        <p class="date">{{ $isEnglish ? $date->translatedFormat('l, F j, Y') : ucfirst($date->translatedFormat('l j F Y')) }}</p>
        @if ($wedding->city)<p class="place">{{ $wedding->city }}</p>@endif

        <table class="ticket">
            <tr>
                <td class="qr"><img src="{{ $qr }}" alt="{{ __('QR code d\'entrée') }}"></td>
                <td class="ticket-info">
                    <p class="ticket-title">{{ __('Billet d\'entrée') }}</p>
                    <p class="people">{{ trans_choice(':count personne|:count personnes', $people, ['count' => $people]) }}</p>
                    @if ($guest->table_name)
                        <p class="table-name">{{ $guest->table_name }}</p>
                    @endif
                    <p class="code">{{ $guest->checkin_code_formatted }}</p>
                    <p class="hint">{{ __('À présenter à l\'accueil, sur papier ou sur votre téléphone.') }}</p>
                    <p class="hint"><strong>{{ __('Billet personnel · ne pas transférer') }}</strong></p>
                </td>
            </tr>
        </table>

        @if ($events->isNotEmpty())
            <table class="program">
                @foreach ($events as $event)
                    <tr>
                        <td class="when">{{ $isEnglish ? $event->starts_at->translatedFormat('D, M j').' · '.$event->starts_at->format('g:i A') : ucfirst($event->starts_at->translatedFormat('D j M')).' · '.$event->starts_at->format('H\hi') }}</td>
                        <td class="what"><strong>{{ $event->title }}</strong><br><span class="venue">{{ $event->venue_name }}</span></td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="footer">
        <p>{{ __('Invitation créée avec') }} OuiDay</p>
    </div>

    <div class="band band-bottom">
        <table><tr>@for ($i = 0; $i < 36; $i++)<td style="background: {{ $style['band'][$i % count($style['band'])] }}"></td>@endfor</tr></table>
    </div>
</body>
</html>
