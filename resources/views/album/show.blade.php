{{--
    Album photo partagé : ouvert avec le QR code posé sur les tables.
    Page autonome aux couleurs du thème du mariage, légère (3G), sans compte.
--}}
@php $palette = \App\Support\ThemePalette::build($theme, $wedding->custom_colors); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="only light">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $palette['browser'] ?? $theme->browserColor() }}">
    <title>{{ __('Album photo') }} · {{ $wedding->couple_names }}</title>
    @include('partials.favicons')
    @include('partials.theme-fonts', ['theme' => $theme])
    <style>
        @include($theme->view('style'))
        {!! $palette['css'] !!}
        *{box-sizing:border-box;margin:0}
        body{min-height:100vh;background:var(--bg);color:var(--on-bg);font-family:var(--font-body),Georgia,serif;-webkit-font-smoothing:antialiased}
        .wrap{max-width:1100px;margin:0 auto;padding:28px 16px 64px}
        header{text-align:center;padding:24px 0 8px}
        .eyebrow{font-size:.7rem;font-weight:600;letter-spacing:.28em;text-transform:uppercase;color:var(--muted-on-bg)}
        h1{margin-top:10px;font-family:var(--font-script),cursive;font-weight:400;font-size:clamp(2.6rem,9vw,4.4rem);line-height:1.1;color:var(--title)}
        .lead{max-width:30rem;margin:12px auto 0;color:var(--muted-on-bg);line-height:1.6}
        .upload{max-width:30rem;margin:28px auto 0;padding:22px;border-radius:22px;background:var(--paper);color:var(--ink);box-shadow:0 24px 50px -30px rgba(0,0,0,.6)}
        .upload label{display:block;font-size:.85rem;font-weight:600;color:var(--ink-soft)}
        .upload input[type=text]{margin-top:6px;width:100%;padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff;font:inherit;color:var(--ink)}
        .pick{margin-top:14px;display:flex;align-items:center;justify-content:center;gap:10px;padding:18px;border:2px dashed var(--line);border-radius:16px;cursor:pointer;font-weight:600;color:var(--accent-dark)}
        .pick input{position:absolute;width:1px;height:1px;opacity:0}
        .btn{margin-top:14px;width:100%;padding:14px;border:0;border-radius:999px;background:var(--accent);color:var(--card-ink,#1F1A12);font:600 1rem/1 var(--font-body),Georgia,serif;cursor:pointer}
        .btn[disabled]{opacity:.6}
        .note{margin-top:10px;font-size:.78rem;color:var(--ink-soft);text-align:center}
        .flash{max-width:30rem;margin:20px auto 0;padding:12px 16px;border-radius:14px;background:rgba(var(--accent-rgb),.18);text-align:center}
        .errors{margin-top:10px;font-size:.85rem;color:#B5532A}
        .grid{columns:2;column-gap:10px;margin-top:36px}
        @media(min-width:640px){.grid{columns:3}}
        @media(min-width:1000px){.grid{columns:4}}
        figure{break-inside:avoid;margin:0 0 10px;border-radius:14px;overflow:hidden;background:var(--glass)}
        figure img{display:block;width:100%;height:auto}
        figcaption{padding:6px 10px;font-size:.75rem;color:var(--muted-on-bg)}
        .empty{margin-top:36px;text-align:center;color:var(--muted-on-bg)}
        .pages{margin-top:24px;display:flex;justify-content:center;gap:12px}
        .pages a{color:var(--title)}
        .lang{position:absolute;top:14px;right:16px;font:600 .75rem/1 system-ui,sans-serif;letter-spacing:.08em}
        .lang a{color:var(--muted-on-bg);text-decoration:none;padding:6px}
        .lang a[aria-current]{color:var(--title)}
    </style>
</head>
<body>
    <nav class="lang" aria-label="Langue">
        <a href="?lang=fr" @if (app()->getLocale() === 'fr') aria-current="true" @endif>FR</a>
        <a href="?lang=en" @if (app()->getLocale() === 'en') aria-current="true" @endif>EN</a>
    </nav>

    <div class="wrap">
        <header>
            <p class="eyebrow">{{ __('Album photo du mariage') }}</p>
            <h1>{{ $wedding->couple_names }}</h1>
            <p class="lead">{{ __('Partagez vos plus belles photos de la fête : elles rejoindront l\'album des mariés et de tous les invités.') }}</p>
        </header>

        @if (session('status'))
            <p class="flash" role="status">{{ session('status') }}</p>
        @endif

        <form class="upload" method="POST" action="{{ route('album.store', $wedding->album_key) }}" enctype="multipart/form-data"
              onsubmit="this.querySelector('.btn').disabled = true; this.querySelector('.btn').textContent = @js(__('Envoi en cours…'))">
            @csrf
            <label for="uploader_name">{{ __('Votre prénom (facultatif)') }}</label>
            <input id="uploader_name" type="text" name="uploader_name" maxlength="100" value="{{ old('uploader_name') }}" placeholder="{{ __('Ex : Tante Yawa') }}">
            <label class="pick">
                <input type="file" name="photos[]" accept="image/*" multiple required
                       onchange="this.parentElement.querySelector('span').textContent = this.files.length ? this.files.length + ' ' + @js(__('photo(s) choisie(s)')) : @js(__('Choisir des photos'))">
                <span>{{ __('Choisir des photos') }}</span>
            </label>
            @if ($errors->any())
                <p class="errors" role="alert">{{ $errors->first() }}</p>
            @endif
            <button class="btn">{{ __('Ajouter à l\'album') }}</button>
            <p class="note">{{ __('10 photos maximum par envoi.') }}</p>
        </form>

        @if ($photos->isEmpty())
            <p class="empty">{{ __('Soyez le premier à partager une photo !') }}</p>
        @else
            <div class="grid">
                @foreach ($photos as $photo)
                    <figure>
                        <a href="{{ $photo->url }}" target="_blank" rel="noopener">
                            <img src="{{ $photo->url }}" alt="{{ __('Photo de :name', ['name' => $photo->author_name ?? __('un invité')]) }}" loading="lazy" @if ($photo->width) width="{{ $photo->width }}" height="{{ $photo->height }}" @endif>
                        </a>
                        @if ($photo->author_name)
                            <figcaption>{{ $photo->author_name }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
            <div class="pages">
                @if ($photos->previousPageUrl())<a href="{{ $photos->previousPageUrl() }}">← {{ __('Précédentes') }}</a>@endif
                @if ($photos->nextPageUrl())<a href="{{ $photos->nextPageUrl() }}">{{ __('Suivantes') }} →</a>@endif
            </div>
        @endif
    </div>
</body>
</html>
