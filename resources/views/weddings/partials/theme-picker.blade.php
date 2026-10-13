{{-- Choix du thème : une carte par univers, avec ses couleurs et un lien vers sa démo. --}}
@include('partials.fonts', ['set' => 'picker'])
@include('partials.fonts', ['set' => 'brand'])

<div class="mt-3 grid gap-3 {{ $grid ?? 'sm:grid-cols-2 lg:grid-cols-4' }}">
    @foreach (\App\Enums\WeddingTheme::cases() as $theme)
        @php $p = $theme->preview(); @endphp
        <label class="group relative cursor-pointer">
            <input type="radio" name="theme" value="{{ $theme->value }}" class="peer sr-only" @checked($selected === $theme->value)
                   @isset($model) x-model="{{ $model }}" @endisset>
            <span class="flex h-full flex-col overflow-hidden rounded-2xl ring-1 ring-ivory-200 transition peer-checked:ring-2 peer-checked:ring-gold-500 peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400">
                <span class="relative flex h-24 items-center justify-center" style="background: {{ $p['bg'] }}">
                    <span class="absolute inset-x-0 top-0 h-2" style="background: {{ $p['band'] }}"></span>
                    <span class="text-3xl" style="font-family: {{ $p['font'] }}; color: {{ $p['fg'] }}">K &amp; E</span>
                </span>
                <span class="block flex-1 bg-white px-4 py-3">
                    <span class="flex items-baseline justify-between gap-2">
                        <span class="font-semibold text-ink-900">{{ $theme->label() }}</span>
                        <span class="shrink-0 text-[0.65rem] uppercase tracking-wider text-gold-600" title="Construction de l'invitation : ouverture, annonce, cartes et effets">{{ $theme->structure()->label() }}</span>
                    </span>
                    <span class="block text-xs text-ink-500">{{ $theme->description() }}</span>
                </span>
            </span>
            @if ($theme->demoUrl())
                <a href="{{ $theme->demoUrl() }}" target="_blank" rel="noopener"
                   class="absolute right-2 top-4 rounded-full bg-white/90 px-2.5 py-1 text-[0.65rem] font-semibold text-ink-700 opacity-0 shadow-soft transition group-hover:opacity-100 focus:opacity-100 max-sm:opacity-100">
                    Voir la démo ↗
                </a>
            @endif
        </label>
    @endforeach
</div>
