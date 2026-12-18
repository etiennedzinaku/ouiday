{{--
    Page « billet » : affichée quand un QR code d'entrée est scanné avec un
    appareil photo ordinaire. Confirme que le billet est valide, sans donner
    accès à l'invitation. Page autonome (CSS en ligne), très légère.
--}}
@php $people = $guest->expected_people; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Billet d\'entrée') }} · {{ $wedding->couple_names }}</title>
    @include('partials.favicons')
    @include('partials.fonts', ['set' => 'brand'])
    <style>
        *{box-sizing:border-box;margin:0}
        body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#FDFBF7;color:#2A221D;font-family:Manrope,system-ui,sans-serif;text-align:center}
        .card{width:100%;max-width:380px;padding:36px 28px;border-radius:24px;background:#fff;border:1px solid #EFE5D3;box-shadow:0 20px 50px -30px rgba(28,23,20,.4)}
        .ok{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:#EEF5F0;color:#2F6446;font-size:.8rem;font-weight:600}
        .eyebrow{margin-top:22px;font-size:.68rem;font-weight:600;letter-spacing:.24em;text-transform:uppercase;color:#9A7330}
        .guest{margin-top:6px;font-family:"Cormorant Garamond",Georgia,serif;font-weight:600;font-size:2.2rem;line-height:1.1}
        .meta{margin-top:10px;color:#6B5E54}
        .couple{margin-top:26px;padding-top:20px;border-top:1px solid #EFE5D3;font-family:"Cormorant Garamond",Georgia,serif;font-style:italic;font-size:1.6rem;color:#7A5A26}
        .date{margin-top:2px;font-size:.85rem;color:#6B5E54}
        .hint{margin-top:22px;font-size:.82rem;color:#8F8277}
    </style>
</head>
<body>
    <main class="card">
        <span class="ok">✓ {{ __('Billet d\'entrée valide') }}</span>
        <p class="eyebrow">{{ __('Invité(e)') }}</p>
        <p class="guest">{{ $guest->display_name }}</p>
        <p class="meta">{{ trans_choice(':count personne|:count personnes', $people, ['count' => $people]) }}@if ($guest->table_name) · {{ $guest->table_label }}@endif</p>
        <p class="couple">{{ __('Mariage de :couple', ['couple' => $wedding->couple_names]) }}</p>
        <p class="date">{{ app()->getLocale() === 'en' ? $wedding->wedding_date->translatedFormat('l, F j, Y') : ucfirst($wedding->wedding_date->translatedFormat('l j F Y')) }}</p>
        <p class="hint">{{ __('Présentez ce QR code à l\'accueil le jour J : l\'équipe le scannera pour vous faire entrer.') }}</p>
        <p class="hint"><strong>{{ __('Billet personnel · ne pas transférer') }}</strong></p>
    </main>
</body>
</html>
