{{-- Choix du thème : une carte par univers, avec ses couleurs. --}}
@php
    $previews = [
        'royal_kente' => ['bg' => '#0B2E24', 'fg' => '#F0D27E', 'band' => 'repeating-linear-gradient(90deg,#D9AE45 0 10px,#1A1208 10px 13px,#1E6B47 13px 22px,#1A1208 22px 25px,#B5532A 25px 35px)', 'font' => "'Great Vibes', cursive"],
        'elegance_or' => ['bg' => '#FBF8F2', 'fg' => '#8A6B30', 'band' => 'linear-gradient(#B08D4A,#B08D4A) top/100% 1px no-repeat, linear-gradient(#B08D4A,#B08D4A) bottom/100% 1px no-repeat', 'font' => "'Pinyon Script', cursive"],
        'moka_champagne' => ['bg' => '#F7F2EB', 'fg' => '#6F4E3D', 'band' => 'linear-gradient(90deg,#C9A97C,#A47864,#C9A97C)', 'font' => "'Allura', cursive"],
        'jardin_floral' => ['bg' => '#FBF3F1', 'fg' => '#A0606C', 'band' => 'radial-gradient(circle,#C88A94 2.5px,transparent 3px) 0 50%/14px 100% repeat-x', 'font' => "'Parisienne', cursive"],
    ];
@endphp
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Pinyon+Script&family=Parisienne&family=Allura&display=swap">

<div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    @foreach (\App\Enums\WeddingTheme::cases() as $theme)
        @php $p = $previews[$theme->value]; @endphp
        <label class="group cursor-pointer">
            <input type="radio" name="theme" value="{{ $theme->value }}" class="peer sr-only" @checked($selected === $theme->value)
                   @isset($model) x-model="{{ $model }}" @endisset>
            <span class="block overflow-hidden rounded-2xl ring-1 ring-ivory-200 transition peer-checked:ring-2 peer-checked:ring-gold-500 peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400">
                <span class="relative flex h-24 items-center justify-center" style="background: {{ $p['bg'] }}">
                    <span class="absolute inset-x-0 top-0 h-2" style="background: {{ $p['band'] }}"></span>
                    <span class="text-3xl" style="font-family: {{ $p['font'] }}; color: {{ $p['fg'] }}">K &amp; E</span>
                </span>
                <span class="block bg-white px-4 py-3">
                    <span class="block font-semibold text-ink-900">{{ $theme->label() }}</span>
                    <span class="block text-xs text-ink-500">{{ $theme->description() }}</span>
                </span>
            </span>
        </label>
    @endforeach
</div>
