{{-- Choix du style de déroulement de l'invitation, avec un croquis de chacun. --}}
<div class="mt-3 grid gap-3 sm:grid-cols-3">
    @foreach (\App\Enums\InvitationLayout::cases() as $layout)
        <label class="group cursor-pointer">
            <input type="radio" name="layout" value="{{ $layout->value }}" class="peer sr-only" @checked($selected === $layout->value)
                   @isset($model) x-model="{{ $model }}" @endisset>
            <span class="block h-full overflow-hidden rounded-2xl ring-1 ring-ivory-200 transition peer-checked:ring-2 peer-checked:ring-gold-500 peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400">
                <span class="flex h-28 items-center justify-center bg-ink-900 text-gold-300">
                    @switch($layout)
                        @case(\App\Enums\InvitationLayout::Defile)
                            {{-- Téléphone avec des cartes empilées et une flèche de défilement. --}}
                            <svg class="h-20 w-auto" viewBox="0 0 60 90" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <rect x="10" y="3" width="40" height="84" rx="7"/>
                                <rect x="16" y="12" width="28" height="16" rx="2" fill="currentColor" fill-opacity=".25"/>
                                <rect x="16" y="32" width="28" height="12" rx="2" fill="currentColor" fill-opacity=".15"/>
                                <rect x="16" y="48" width="28" height="12" rx="2" fill="currentColor" fill-opacity=".15"/>
                                <path d="M30 66v12m-5-5 5 5 5-5"/>
                            </svg>
                            @break
                        @case(\App\Enums\InvitationLayout::Stories)
                            {{-- Téléphone plein écran avec barres de progression et un doigt qui touche. --}}
                            <svg class="h-20 w-auto" viewBox="0 0 60 90" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <rect x="10" y="3" width="40" height="84" rx="7"/>
                                <path d="M15 11h8M26 11h8M37 11h8" stroke-width="2.4" stroke-linecap="round"/>
                                <path d="M15 11h8" stroke-width="2.4" stroke-linecap="round" stroke="#fff"/>
                                <circle cx="30" cy="42" r="10" fill="currentColor" fill-opacity=".2"/>
                                <path d="M24 64h12M27 70h6" stroke-linecap="round"/>
                                <circle cx="44" cy="52" r="5" fill="#fff" fill-opacity=".35" stroke="none"/>
                            </svg>
                            @break
                        @case(\App\Enums\InvitationLayout::Livret)
                            {{-- Livret ouvert, une page en train de tourner. --}}
                            <svg class="h-20 w-auto" viewBox="0 0 100 70" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M50 12C40 6 22 6 8 10v50c14-4 32-4 42 2 10-6 28-6 42-2V10C78 6 60 6 50 12z"/>
                                <path d="M50 12v50"/>
                                <path d="M50 12c8-6 20-9 30-4l-6 46c-9-3-17-1-24 8" fill="currentColor" fill-opacity=".2"/>
                                <path d="M16 22h22M16 30h22M16 38h16" stroke-linecap="round" stroke-opacity=".6"/>
                            </svg>
                            @break
                        @case(\App\Enums\InvitationLayout::Carte)
                            {{-- Une carte, et son billet QR. --}}
                            <svg class="h-20 w-auto" viewBox="0 0 100 70" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <rect x="28" y="4" width="44" height="62" rx="5"/>
                                <path d="M38 14h24M42 20h16" stroke-linecap="round" stroke-opacity=".6"/>
                                <rect x="40" y="30" width="20" height="20" rx="1.5" fill="currentColor" fill-opacity=".15"/>
                                <path d="M44 34h4v4h-4zM52 34h4v4h-4zM44 42h4v4h-4zM52 42h2M54 44v2" stroke-width="1.2"/>
                                <path d="M40 57h20" stroke-linecap="round" stroke-opacity=".6"/>
                            </svg>
                            @break
                    @endswitch
                </span>
                <span class="block bg-white px-4 py-3">
                    <span class="block font-semibold text-ink-900">{{ $layout->label() }}</span>
                    <span class="block text-xs text-ink-500">{{ $layout->description() }}</span>
                </span>
            </span>
        </label>
    @endforeach
</div>
