@php
    use App\Support\CurrentWedding;

    $user = Auth::user();
    $current = CurrentWedding::for(request());

    // Couple qui a plusieurs événements (mariage, réception envoyée à part) : sélecteur sous le menu.
    $coupleWeddings = $user->isCouple() ? $user->weddings : collect();

    // Liens du menu selon le rôle. Les liens « mariage » portent sur le mariage en cours.
    $weddingLinks = $current ? [
        ['label' => 'Tableau de bord', 'route' => 'couple.dashboard', 'active' => 'couple.dashboard'],
        ['label' => 'Invitation', 'url' => route('weddings.edit', $current), 'active' => 'weddings.*'],
        ['label' => 'Invités', 'route' => 'couple.guests.index', 'active' => 'couple.guests.*'],
        ['label' => 'Tables', 'route' => 'couple.seating', 'active' => 'couple.seating*'],
        ['label' => 'Jour J', 'route' => 'couple.live', 'active' => 'couple.live*'],
    ] : [];

    // Pages secondaires, regroupées dans « Plus ».
    $moreLinks = $current ? [
        ['label' => 'Messages des invités', 'route' => 'couple.messages', 'active' => 'couple.messages'],
        ['label' => 'Album photo', 'route' => 'couple.album', 'active' => 'couple.album*'],
        ['label' => 'Bénédictions vocales', 'route' => 'couple.blessings', 'active' => 'couple.blessings*'],
        ['label' => 'Jeu des mariés', 'route' => 'couple.quiz', 'active' => 'couple.quiz*'],
    ] : [];

    // Le couple consulte ses réponses et envoie ses invitations : le reste est préparé par l'équipe.
    if ($current && ! $user->can('manageGuests', $current)) {
        $weddingLinks = [
            ['label' => 'Tableau de bord', 'route' => 'couple.dashboard', 'active' => 'couple.dashboard'],
            ['label' => 'Invités', 'route' => 'couple.guests.index', 'active' => 'couple.guests.*'],
            ['label' => 'Messages des invités', 'route' => 'couple.messages', 'active' => 'couple.messages'],
        ];
        $moreLinks = [
            ['label' => 'Album photo', 'route' => 'couple.album', 'active' => 'couple.album*'],
            ['label' => 'Bénédictions vocales', 'route' => 'couple.blessings', 'active' => 'couple.blessings*'],
        ];
        if ($current->quiz_enabled && $current->quiz_mode === \App\Enums\QuizMode::Invitation) {
            $moreLinks[] = ['label' => 'Résultats du quiz', 'route' => 'couple.quiz.results', 'active' => 'couple.quiz.results'];
        }
    }

    // Admin et organisateur : leur liste, puis le mariage qu'ils gèrent en ce moment.
    $links = match (true) {
        $user->isAdmin() => [['label' => 'Mariages', 'route' => 'admin.dashboard', 'active' => 'admin.*'], ...array_slice($weddingLinks, 0, 4)],
        $user->isOrganizer() => [['label' => 'Mes mariages', 'route' => 'organizer.dashboard', 'active' => 'organizer.*'], ...array_slice($weddingLinks, 0, 4)],
        default => $current ? $weddingLinks : [['label' => 'Mon mariage', 'route' => 'couple.dashboard', 'active' => 'couple.dashboard']],
    };

    if (($user->isAdmin() || $user->isOrganizer()) && $current) {
        array_unshift($moreLinks, $weddingLinks[4]);
    }

    $href = fn (array $link) => $link['url'] ?? route($link['route']);
    $isActive = fn (array $link) => request()->routeIs($link['active']);
    $moreActive = collect($moreLinks)->contains(fn ($link) => $isActive($link));

    $unread = $user->unreadNotifications()->count();
    $latest = $user->notifications()->limit(6)->get();

    $initials = collect(preg_split('/[\s&]+/', $user->name, -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-ivory-200/80 bg-ivory-50/85 backdrop-blur-md">
    <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-8">
            <a href="{{ route('dashboard') }}" class="shrink-0"><x-brand /></a>

            <div class="hidden items-center gap-1 lg:flex">
                @foreach ($links as $link)
                    <x-nav-link :href="$href($link)" :active="$isActive($link)">{{ $link['label'] }}</x-nav-link>
                @endforeach

                @if ($moreLinks)
                    <x-dropdown align="left" width="w-56">
                        <x-slot name="trigger">
                            <button @class(['inline-flex items-center gap-1 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink-900 text-ivory-50' => $moreActive, 'text-ink-600 hover:bg-white hover:text-ink-900' => ! $moreActive])>
                                Plus
                                <svg class="h-4 w-4 opacity-70" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            @foreach ($moreLinks as $link)
                                <x-dropdown-link :href="$href($link)">{{ $link['label'] }}</x-dropdown-link>
                            @endforeach
                        </x-slot>
                    </x-dropdown>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2">
            {{-- Mariage en cours (organisateur). --}}
            @if ($user->isOrganizer() && $current)
                <a href="{{ route('organizer.dashboard') }}" class="hidden max-w-[12rem] truncate rounded-full bg-gold-100 px-4 py-2 text-xs font-semibold text-gold-700 xl:block" title="Changer de mariage">
                    {{ $current->couple_names }}
                </a>
            @endif

            {{-- Cloche des notifications. --}}
            <x-dropdown align="right" width="w-[calc(100vw-5.5rem)] sm:w-80">
                <x-slot name="trigger">
                    <button class="relative flex h-11 w-11 items-center justify-center rounded-full border border-ivory-200 bg-white text-ink-700 transition hover:border-gold-300" aria-label="Notifications{{ $unread ? ' ('.$unread.' nouvelle'.($unread > 1 ? 's' : '').')' : '' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if ($unread)
                            <span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-clay-500 px-1 text-[0.65rem] font-bold text-white ring-2 ring-ivory-50">{{ $unread > 9 ? '9+' : $unread }}</span>
                        @endif
                    </button>
                </x-slot>
                <x-slot name="content">
                    <div class="flex items-center justify-between px-3 pb-2 pt-1.5">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-600">Notifications</p>
                        @if ($unread)
                            <form method="POST" action="{{ route('notifications.read') }}">
                                @csrf
                                <button class="text-xs font-semibold text-ink-500 hover:text-ink-900">Tout marquer lu</button>
                            </form>
                        @endif
                    </div>
                    <div class="max-h-96 overflow-y-auto">
                        @forelse ($latest as $notification)
                            @include('partials.notification-item', ['notification' => $notification, 'compact' => true])
                        @empty
                            <p class="px-3 py-6 text-center text-sm text-ink-500">Les réponses de vos invités s'afficheront ici.</p>
                        @endforelse
                    </div>
                    <div class="mt-1 border-t border-ivory-200 pt-1">
                        <x-dropdown-link :href="route('notifications')">Tout voir</x-dropdown-link>
                    </div>
                </x-slot>
            </x-dropdown>

            {{-- Menu du compte. --}}
            <div class="hidden sm:block">
                <x-dropdown align="right" width="w-60">
                    <x-slot name="trigger">
                        <button class="flex items-center gap-3 rounded-full border border-ivory-200 bg-white py-1.5 pe-4 ps-1.5 text-sm transition hover:border-gold-300">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-gold-400 to-gold-600 text-xs font-bold text-white">{{ $initials }}</span>
                            <span class="max-w-[9rem] truncate font-medium text-ink-800">{{ $user->name }}</span>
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
            <button @click="open = ! open" class="flex h-11 w-11 items-center justify-center rounded-full border border-ivory-200 bg-white text-ink-700 lg:hidden" aria-label="Menu" :aria-expanded="open">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h10" />
                    <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-width="1.8" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Mariage / réception : le couple passe d'un événement à l'autre. --}}
    @if ($coupleWeddings->count() > 1)
        <div class="border-t border-ivory-200/80 bg-white/70">
            <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <span class="hidden text-[0.7rem] font-semibold uppercase tracking-[0.18em] text-ink-400 sm:inline">Vous gérez</span>
                <div class="inline-flex min-w-0 max-w-full gap-1 rounded-full bg-ivory-100 p-1 ring-1 ring-ivory-200" role="tablist" aria-label="Événement">
                    @foreach ($coupleWeddings as $event)
                        <form method="POST" action="{{ route('couple.switch', $event) }}" class="min-w-0">
                            @csrf
                            <button role="tab" title="{{ $event->short_label }}" aria-selected="{{ $current?->is($event) ? 'true' : 'false' }}"
                                    @class(['block max-w-[10rem] truncate rounded-full px-4 py-2 text-sm font-semibold transition sm:max-w-xs sm:px-5', 'bg-ink-900 text-ivory-50 shadow-soft' => $current?->is($event), 'text-ink-600 hover:bg-white hover:text-ink-900' => ! $current?->is($event)])>
                                {{ $event->short_label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Menu mobile. --}}
    <div x-show="open" x-transition.opacity style="display: none;" class="max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-ivory-200 bg-ivory-50 px-4 pb-5 pt-3 lg:hidden">
        @if ($user->isOrganizer() && $current)
            <p class="px-4 pb-2 text-xs font-semibold uppercase tracking-[0.14em] text-gold-600">{{ $current->couple_names }}</p>
        @endif
        <div class="space-y-1">
            @foreach ([...$links, ...$moreLinks] as $link)
                <x-responsive-nav-link :href="$href($link)" :active="$isActive($link)">{{ $link['label'] }}</x-responsive-nav-link>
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
