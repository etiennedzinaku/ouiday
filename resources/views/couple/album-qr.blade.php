{{-- Affichette à imprimer : QR code de l'album, à poser sur chaque table. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.brand-head', ['title' => 'QR code de l\'album'])
    <style>
        @page { size: A5; margin: 0; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body class="bg-ivory-100 font-sans text-ink-900 antialiased">
    <div class="no-print mx-auto flex max-w-md items-center justify-between gap-3 px-4 py-4">
        <a href="{{ route('couple.album') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Retour à l'album</a>
        <button onclick="window.print()" class="rounded-full bg-ink-900 px-5 py-2.5 text-sm font-semibold text-ivory-50">Imprimer</button>
    </div>

    <main class="mx-auto flex min-h-[90vh] max-w-md flex-col items-center justify-center bg-ivory-50 px-10 py-14 text-center shadow-lift print:min-h-screen print:shadow-none">
        <p class="eyebrow">Partagez vos photos</p>
        <h1 class="mt-4 font-serif text-5xl italic leading-tight">{{ $wedding->couple_names }}</h1>
        <div class="gold-rule my-6 w-40 text-[0.6rem]">◆</div>
        <p class="max-w-xs text-ink-600">Scannez avec l'appareil photo de votre téléphone et déposez vos plus beaux clichés de la fête.</p>
        <div class="mt-8 w-56 rounded-3xl bg-white p-5 text-ink-900 ring-1 ring-gold-300 [&>svg]:h-auto [&>svg]:w-full">{!! $qr !!}</div>
        <p class="mt-6 text-sm text-ink-500">Scan with your phone camera to share your photos</p>
        <p class="mt-10 text-xs uppercase tracking-[0.2em] text-ink-400">OuiDay</p>
    </main>
</body>
</html>
