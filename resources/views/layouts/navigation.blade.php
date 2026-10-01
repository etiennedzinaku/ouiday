@php
    $user = Auth::user();

    // Liens du menu selon le rôle (complétés dans les phases 4 et 5).
    $links = $user->isAdmin()
        ? [['label' => 'Mariages', 'route' => 'admin.dashboard', 'active' => 'admin.*']]
        : [
            ['label' => 'Mon mariage', 'route' => 'couple.dashboard', 'active' => 'couple.dashboard'],
            ['label' => 'Invités', 'route' => 'couple.guests.index', 'active' => 'couple.guests.*'],
            ['label' => 'Messages', 'route' => 'couple.messages', 'active' => 'couple.messages'],
        ];

    // Compte couple sans mariage rattaché : seul le tableau de bord a du sens.
    if ($user->isCouple() && ! $user->wedding) {
        $links = array_slice($links, 0, 1);
    }

    $initials = collect(preg_split('/[\s&]+/', $user->name, -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-ivory-200/80 bg-ivory-50/85 backdrop-blur-md">
    <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-10">
            <a href="{{ route('dashboard') }}"><x-brand /></a>

            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($links as $link)
                    <x-nav-link :href="route($link['route'])" :active="request()->routeIs($link['active'])">{{ $link['label'] }}</x-nav-link>
                @endforeach
            </div>
        </div>

        {{-- Menu du compte. --}}
        <div class="hidden sm:block">
            <x-dropdown align="right" width="w-60">
                <x-slot name="trigger">
                    <button class="flex items-center gap-3 rounded-full border border-ivory-200 bg-white py-1.5 pe-4 ps-1.5 text-sm transition hover:border-gold-300">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-gold-400 to-gold-600 text-xs font-bold text-white">{{ $initials }}</span>
                        <span class="font-medium text-ink-800">{{ $user->name }}</span>
                        <svg class="h-4 w-4 text-ink-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="px-3 pb-2 pt-1.5">
                        <p class="text-xs uppercase tracking-[0.14em] text-gold-600">{{ $user->role->label() }}</p>
                        <p class="truncate text-sm text-ink-500">{{ $user->email }}</p>
                    </div>
                    <div class="my-1 border-t border-ivory-200"></div>
                    <x-dropdown-link :href="route('profile.edit')">Mon profil</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Se déconnecter</x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>

        {{-- Bouton menu mobile. --}}
        <button @click="open = ! open" class="flex h-11 w-11 items-center justify-center rounded-full border border-ivory-200 bg-white text-ink-700 sm:hidden" aria-label="Menu">
            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h10" />
                <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-width="1.8" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Menu mobile. --}}
    <div x-show="open" x-transition.opacity style="display: none;" class="border-t border-ivory-200 bg-ivory-50 px-4 pb-5 pt-3 sm:hidden">
        <div class="space-y-1">
            @foreach ($links as $link)
                <x-responsive-nav-link :href="route($link['route'])" :active="request()->routeIs($link['active'])">{{ $link['label'] }}</x-responsive-nav-link>
            @endforeach
        </div>

        <div class="mt-4 flex items-center gap-3 border-t border-ivory-200 px-1 pt-4">
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-gold-400 to-gold-600 text-sm font-bold text-white">{{ $initials }}</span>
            <div class="min-w-0">
                <p class="font-semibold text-ink-900">{{ $user->name }}</p>
                <p class="truncate text-sm text-ink-500">{{ $user->email }}</p>
            </div>
        </div>
        <div class="mt-3 space-y-1">
            <x-responsive-nav-link :href="route('profile.edit')">Mon profil</x-responsive-nav-link>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Se déconnecter</x-responsive-nav-link>
            </form>
        </div>
    </div>
</nav>
