{{-- Liste des invités du couple : filtres, recherche, envoi WhatsApp, actions. --}}
@php
    use App\Enums\RsvpStatus;
    use App\Support\PhoneNumber;
    use App\Support\WhatsAppMessage;

    $pill = [
        'confirme' => 'bg-sage-50 text-sage-700',
        'decline' => 'bg-clay-50 text-clay-700',
        'en_attente' => 'bg-amber-50 text-amber-700',
    ];
    $import = session('import');
    // Le couple voit sa liste et envoie ; ajouter, modifier ou importer : l'équipe.
    $canManage = auth()->user()->can('manageGuests', $wedding);
    // Le couple complète aussi sa liste : numéros manquants, familles à scinder.
    $canComplete = auth()->user()->can('sendInvitations', $wedding) && ! $isOver;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
                <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Vos <span class="italic text-gold-600">invités</span></h1>
                <p class="mt-2 text-ink-500">{{ $total }} invitation{{ $total > 1 ? 's' : '' }} · {{ $stats['sent'] }} envoyée{{ $stats['sent'] > 1 ? 's' : '' }} · {{ $stats['expected_people'] }} personne{{ $stats['expected_people'] > 1 ? 's' : '' }} attendue{{ $stats['expected_people'] > 1 ? 's' : '' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($total > 0)
                    <a href="{{ route('couple.guests.send', $counts['non_envoye'] ? ['groupe' => 'non_envoye'] : []) }}" class="inline-flex items-center gap-2 rounded-full bg-[#1F8F55] px-5 py-3 text-sm font-semibold text-white shadow-soft hover:bg-[#187446]">
                        @include('partials.whatsapp-icon', ['class' => 'h-4 w-4'])
                        Envoi en série
                    </a>
                @endif
                @if ($canManage)
                <a href="{{ route('couple.guests.create') }}" class="inline-flex items-center gap-2 rounded-full bg-ink-900 px-5 py-3 text-sm font-semibold text-ivory-50 shadow-soft hover:bg-ink-800">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                    Ajouter
                </a>
                @if ($wedding->parent_id)
                    <a href="{{ route('couple.guests.from-parent') }}" class="inline-flex items-center gap-2 rounded-full border border-gold-400 bg-gold-100 px-5 py-3 text-sm font-semibold text-gold-700 hover:bg-gold-200">Ajouter depuis la liste du mariage</a>
                @endif
                <a href="{{ route('couple.guests.import') }}" class="rounded-full border border-ivory-300 bg-white px-5 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">Importer Excel</a>
                <a href="{{ route('couple.guests.export') }}" class="rounded-full border border-ivory-300 bg-white px-5 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">Exporter</a>
                @if ($trashed > 0)
                    <a href="{{ route('couple.guests.trash') }}" class="rounded-full px-4 py-3 text-sm font-semibold text-ink-500 hover:text-ink-900">Corbeille <span class="opacity-60">{{ $trashed }}</span></a>
                @endif
                @endif
            </div>
        </div>
    </x-slot>

    {{-- Messages de confirmation et compte rendu d'import. --}}
    @if (session('status'))
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">
            <span>{{ session('status') }}</span>
            {{-- Annuler une suppression d'un geste. --}}
            @if (session('undo') && $canManage)
                <form method="POST" action="{{ route('couple.guests.restore', session('undo')) }}">
                    @csrf
                    <button class="rounded-full bg-white px-4 py-1.5 font-semibold text-sage-700 ring-1 ring-sage-500/30 hover:bg-sage-500 hover:text-white">Annuler</button>
                </form>
            @endif
        </div>
    @endif
    @if ($import)
        <div class="card mb-6 p-5">
            <p class="font-semibold text-ink-900">Import terminé</p>
            <p class="mt-1 text-sm text-ink-600">
                <strong class="text-sage-700">{{ $import['created'] }}</strong> invité(s) ajouté(s)
                @if ($import['skipped']) · {{ $import['skipped'] }} doublon(s) ignoré(s) @endif
                @if ($import['error_count']) · <span class="text-clay-700">{{ $import['error_count'] }} ligne(s) en erreur</span> @endif
            </p>
            @if ($import['errors'])
                <ul class="mt-3 space-y-1 text-sm text-clay-700">
                    @foreach ($import['errors'] as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($canManage)
    {{-- Messages WhatsApp personnalisables : invitation, relance, remerciement. --}}
    @php
        $kinds = [
            WhatsAppMessage::INVITATION => ['Invitation', 'Le premier envoi du lien'],
            WhatsAppMessage::RELANCE => ['Relance', 'Pour ceux qui n\'ont pas répondu'],
            WhatsAppMessage::MERCI => ['Remerciement', 'Après le mariage, aux invités venus'],
        ];
        $openKind = session('template_kind', old('type', WhatsAppMessage::INVITATION));
    @endphp
    <details class="card group mb-6 overflow-hidden" @if ($errors->has('whatsapp_template') || session('template_kind')) open @endif x-data="{ kind: @js($openKind) }">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 sm:px-6">
            <span class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#1F8F55]/10 text-[#1F8F55] [&>svg]:h-5 [&>svg]:w-5">
                    @include('invitation.partials.whatsapp-icon')
                </span>
                <span>
                    <span class="block font-semibold text-ink-900">Vos messages WhatsApp</span>
                    <span class="block text-sm text-ink-500">Invitation, relance et remerciement, à personnaliser</span>
                </span>
            </span>
            <svg class="h-5 w-5 text-ink-400 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
        </summary>
        <div class="border-t border-ivory-200 px-5 pt-5 sm:px-6">
            <div class="flex gap-2 overflow-x-auto [scrollbar-width:none]" role="tablist">
                @foreach ($kinds as $key => [$label, $hint])
                    <button type="button" role="tab" x-on:click="kind = @js($key)" :aria-selected="kind === @js($key)"
                            :class="kind === @js($key) ? 'bg-ink-900 text-ivory-50' : 'bg-ivory-100 text-ink-600 hover:text-ink-900'"
                            class="shrink-0 rounded-full px-4 py-2 text-left text-sm font-semibold transition">
                        {{ $label }} <span class="hidden font-normal opacity-60 sm:inline">· {{ $hint }}</span>
                    </button>
                @endforeach
            </div>
        </div>
        @foreach ($kinds as $key => [$label])
        <form method="POST" action="{{ route('couple.guests.template.update') }}" class="grid gap-6 p-5 sm:px-6 lg:grid-cols-2" x-show="kind === @js($key)" @if ($key !== $openKind) x-cloak @endif>
            @csrf
            @method('PUT')
            <input type="hidden" name="type" value="{{ $key }}">
            <div>
                <textarea name="whatsapp_template" rows="9" aria-label="Message {{ mb_strtolower($label) }}" class="w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100">{{ $key === $openKind ? old('whatsapp_template', $templates[$key]) : $templates[$key] }}</textarea>
                @if ($key === $openKind)
                    <x-input-error :messages="$errors->get('whatsapp_template')" class="mt-2" />
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-primary-button class="py-2.5">Enregistrer</x-primary-button>
                    <button type="submit" name="whatsapp_template" value="" class="rounded-full px-4 py-2.5 text-sm font-semibold text-ink-500 hover:text-ink-900">Revenir au texte par défaut</button>
                </div>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Repères remplacés automatiquement</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach (WhatsAppMessage::PLACEHOLDERS as $code => $label)
                        <li class="flex gap-3"><code class="rounded-md bg-ivory-100 px-2 py-0.5 font-mono text-xs text-gold-700">{{ $code }}</code><span class="text-ink-600">{{ $label }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-4 text-xs text-ink-400">Si vous oubliez {lien}, il est ajouté automatiquement à la fin. Les invités réglés en anglais reçoivent le texte par défaut en anglais, sauf si vous l'avez personnalisé.</p>
            </div>
        </form>
        @endforeach
    </details>
    @endif

    {{-- Invités de chacun des mariés : chacun envoie à ses propres invités. --}}
    @include('couple.guests.partials.side-tabs', ['route' => 'couple.guests.index', 'params' => array_filter(['filtre' => $filter, 'q' => $search])])

    {{-- Autres personnes qui invitent (la sœur du marié, les parents...) : l'équipe les ajoute ou les retire. --}}
    @if ($canManage)
        @php $currentHost = ctype_digit((string) $side) ? $wedding->hosts->firstWhere('id', (int) $side) : null; @endphp
        <div class="-mt-2 mb-5 flex flex-wrap items-center gap-3 text-sm" x-data="{ adding: @js($errors->has('name')) }">
            <button type="button" x-show="!adding" x-on:click="adding = true; $nextTick(() => $refs.hostName.focus())"
                    class="inline-flex items-center gap-1.5 font-semibold text-gold-700 hover:text-ink-900">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 19.5c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5M18.5 8v6M15.5 11h6"/></svg>
                Ajouter une personne qui invite
            </button>
            <form method="POST" action="{{ route('couple.hosts.store') }}" x-show="adding" x-cloak class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="name" x-ref="hostName" maxlength="60" required value="{{ old('name') }}" placeholder="Ex. : Afi, sœur du marié" aria-label="Nom de la personne"
                       class="w-64 rounded-full border-ivory-300 px-4 py-2 text-sm focus:border-gold-400 focus:ring-gold-100">
                <x-primary-button class="py-2">Ajouter</x-primary-button>
                <button type="button" x-on:click="adding = false" class="px-2 font-semibold text-ink-500 hover:text-ink-900">Annuler</button>
                <x-input-error :messages="$errors->get('name')" class="w-full" />
            </form>
            @if ($currentHost)
                <form method="POST" action="{{ route('couple.hosts.destroy', $currentHost) }}" class="ml-auto"
                      x-data="{ confirming: false }" x-on:submit="if (! confirming) { $event.preventDefault(); confirming = true }">
                    @csrf @method('DELETE')
                    <button class="font-semibold text-ink-500 hover:text-clay-700">
                        <span x-show="!confirming">Retirer {{ $currentHost->name }}</span>
                        <span x-show="confirming" x-cloak>Confirmer : retirer {{ $currentHost->name }} (ses invités restent dans la liste)</span>
                    </button>
                </form>
            @endif
        </div>
    @endif

    {{-- Filtres et recherche. --}}
    <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] lg:mx-0 lg:flex-wrap lg:px-0 [&::-webkit-scrollbar]:hidden">
            <a href="{{ route('couple.guests.index', array_filter(['q' => $search, 'cote' => $side])) }}"
               @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink-900 text-ivory-50' => ! $filter, 'bg-white text-ink-600 ring-1 ring-ivory-200 hover:ring-gold-300' => $filter])>
                Tous <span class="opacity-60">{{ $total }}</span>
            </a>
            @foreach (\App\Models\Guest::FILTERS as $key => $label)
                <a href="{{ route('couple.guests.index', array_filter(['filtre' => $key, 'q' => $search, 'cote' => $side])) }}"
                   @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink-900 text-ivory-50' => $filter === $key, 'bg-white text-ink-600 ring-1 ring-ivory-200 hover:ring-gold-300' => $filter !== $key])>
                    {{ $label }} <span class="opacity-60">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" class="relative lg:w-72">
            @if ($filter) <input type="hidden" name="filtre" value="{{ $filter }}"> @endif
            @if ($side) <input type="hidden" name="cote" value="{{ $side }}"> @endif
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Nom ou téléphone…"
                   class="w-full rounded-full border-ivory-300 bg-white py-2.5 pl-11 pr-4 text-sm focus:border-gold-400 focus:ring-gold-100">
        </form>
    </div>

    {{-- Liste. --}}
    @if ($guests->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            @if ($total === 0)
                <p class="mt-5 font-serif text-3xl text-ink-900">Votre liste est vide</p>
                <p class="mx-auto mt-2 max-w-md text-ink-500">{{ $canManage ? "Ajoutez vos invités un par un, ou importez-les d'un coup depuis un fichier Excel." : "L'équipe OuiDay prépare votre liste : vos invités apparaîtront ici, prêts à recevoir leur invitation." }}</p>
                @if ($canManage)
                <div class="mt-6 flex justify-center gap-3">
                    <a href="{{ route('couple.guests.create') }}" class="rounded-full bg-ink-900 px-5 py-3 text-sm font-semibold text-ivory-50">Ajouter un invité</a>
                    <a href="{{ route('couple.guests.import') }}" class="rounded-full border border-ivory-300 px-5 py-3 text-sm font-semibold text-ink-800">Importer Excel</a>
                </div>
                @endif
            @else
                <p class="mt-5 font-serif text-2xl text-ink-900">Aucun invité ne correspond</p>
                <a href="{{ route('couple.guests.index') }}" class="mt-4 inline-block text-sm font-semibold text-gold-700 hover:underline">Voir tous les invités</a>
            @endif
        </div>
    @else
        <div class="space-y-3">
            @foreach ($guests as $guest)
                <article class="card flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:gap-6" x-data="{ confirmDelete: false, copied: false, sent: @js((bool) $guest->invitation_sent_at) }">
                    {{-- Identité. --}}
                    <div class="flex min-w-0 flex-1 items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-gold-200 to-gold-400 font-serif text-lg text-ink-900">
                            {{ mb_strtoupper(mb_substr($guest->display_name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate font-semibold text-ink-900">{{ $guest->display_name }}</h2>
                                <span class="pill {{ $pill[$guest->rsvp_status->value] }}">{{ $guest->rsvp_status->label() }}</span>
                                @if ($guest->is_test)
                                    <span class="pill bg-ink-900 text-ivory-50" title="Le couple ne voit pas cet invité">Invité d'essai</span>
                                @endif
                                @if ($guest->checked_in_at)
                                    <span class="pill bg-ink-900 text-ivory-50">Arrivé·e {{ $guest->checked_in_at->format('H\hi') }}</span>
                                @endif
                                @if ($guest->shared_alert_at)
                                    <a href="{{ $canManage ? route('couple.guests.edit', $guest).'#lien' : route('couple.guests.index', ['filtre' => 'transfere']) }}" class="pill bg-amber-50 text-amber-700 ring-1 ring-amber-500/30" title="Ce lien a peut-être été transféré">
                                        ⚠ Ouverte sur {{ $guest->devicesCount() }} téléphones
                                    </a>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate text-sm text-ink-500">
                                {{ $guest->full_name }}@if ($guest->phone) · {{ \App\Support\PhoneNumber::format($guest->phone) }}@endif
                            </p>
                            {{-- Liste importée sans les numéros : on l'ajoute ici, sans ouvrir la fiche ni réimporter. --}}
                            @if (! $guest->phone && $canComplete)
                                <form class="mt-2 flex max-w-xs flex-wrap items-center gap-2" x-data="{ phone: '', saving: false, saved: null, error: '' }"
                                      @submit.prevent="saving = true; error = '';
                                          fetch(@js(route('couple.guests.phone', $guest)), { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ phone }) })
                                              .then(async (r) => { const json = await r.json(); if (r.ok) { saved = json.phone } else { error = Object.values(json.errors || {})[0]?.[0] || 'Erreur, réessayez.' } })
                                              .catch(() => error = 'Pas de connexion.')
                                              .finally(() => saving = false)">
                                    <template x-if="!saved">
                                        <span class="flex flex-1 items-center gap-2">
                                            <input type="tel" inputmode="tel" x-model="phone" placeholder="Ajouter le numéro" aria-label="Numéro WhatsApp de {{ $guest->display_name }}"
                                                   class="min-w-0 flex-1 rounded-full border-ivory-300 px-4 py-1.5 text-sm focus:border-gold-400 focus:ring-gold-100">
                                            <button :disabled="saving || phone.length < 8" class="rounded-full bg-ink-900 px-3.5 py-1.5 text-xs font-semibold text-ivory-50 disabled:opacity-40">OK</button>
                                        </span>
                                    </template>
                                    <template x-if="saved">
                                        <span class="flex items-center gap-1.5 text-sm font-semibold text-sage-700">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                            <span x-text="saved"></span>
                                        </span>
                                    </template>
                                    <p x-show="error" x-cloak x-text="error" class="basis-full text-xs text-clay-700"></p>
                                </form>
                            @endif
                            <p class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-400">
                                <span>{{ $guest->max_companions ? '+ '.$guest->max_companions.' accompagnant'.($guest->max_companions > 1 ? 's' : '').' max' : 'Invitation individuelle' }}</span>
                                @if ($guest->rsvp_status === RsvpStatus::Confirme)<span class="font-semibold text-sage-700">{{ $guest->expected_people }} personne{{ $guest->expected_people > 1 ? 's' : '' }}</span>@endif
                                @if ($guest->table_name)<span>{{ $guest->table_label }}</span>@endif
                                {{-- Réponse à chaque événement : ✓ vient, ✕ ne vient pas. --}}
                                <span>
                                    @forelse ($guest->events as $event)
                                        @php $answer = $event->pivot->rsvp_status; @endphp
                                        <span @class(['whitespace-nowrap', 'text-sage-700' => $answer === 'confirme', 'text-clay-700 line-through decoration-clay-500/40' => $answer === 'decline'])>{{ $answer === 'confirme' ? '✓ ' : '' }}{{ $event->title }}</span>@unless ($loop->last) · @endunless
                                    @empty
                                        Aucun événement
                                    @endforelse
                                </span>
                            </p>
                            @if ($guest->companion_names)
                                <p class="mt-1 text-xs text-ink-500">Avec {{ collect($guest->companion_names)->filter()->join(', ', ' et ') }}</p>
                            @endif
                            {{-- Invité de qui ? Chaque prénom s'allume ou s'éteint ; les deux mariés allumés : invité commun, dans les deux onglets. Une autre personne s'allume en plus. --}}
                            @php
                                $hasGroom = $guest->side?->includes(\App\Enums\GuestSide::Groom) ?? false;
                                $hasBride = $guest->side?->includes(\App\Enums\GuestSide::Bride) ?? false;
                                $sideFor = fn (bool $groom, bool $bride) => match (true) { $groom && $bride => 'commun', $groom => 'marie', $bride => 'mariee', default => '' };
                            @endphp
                            <div class="mt-2 inline-flex flex-wrap items-center gap-1 rounded-2xl bg-ivory-100 p-0.5 text-xs"
                                 x-data="{ groom: @js($hasGroom), bride: @js($hasBride), host: @js($guest->host_id), saving: false,
                                     async save(payload, previous) {
                                         this.saving = true;
                                         const response = await fetch(@js(route('couple.guests.side', $guest)), { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' }, body: JSON.stringify(payload) }).catch(() => null);
                                         if (! response?.ok) { [this.groom, this.bride, this.host] = previous; }
                                         this.saving = false;
                                     },
                                     toggle(who) {
                                         const previous = [this.groom, this.bride, this.host];
                                         this[who] = ! this[who];
                                         this.save({ side: this.groom && this.bride ? 'commun' : (this.groom ? 'marie' : (this.bride ? 'mariee' : null)) }, previous);
                                     },
                                     toggleHost(id) {
                                         const previous = [this.groom, this.bride, this.host];
                                         this.host = this.host === id ? null : id;
                                         this.save({ host: this.host }, previous);
                                     } }">
                                <span class="px-2 text-ink-400">Invité de</span>
                                @foreach (['groom' => [\App\Enums\GuestSide::Groom, $sideFor(! $hasGroom, $hasBride)], 'bride' => [\App\Enums\GuestSide::Bride, $sideFor($hasGroom, ! $hasBride)]] as $who => [$guestSide, $nextSide])
                                    <form method="POST" action="{{ route('couple.guests.side', $guest) }}" x-on:submit.prevent="toggle(@js($who))">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="side" value="{{ $nextSide }}">
                                        <button class="rounded-full px-3 py-1 font-semibold transition" x-bind:disabled="saving"
                                                x-bind:class="{{ $who }} ? 'bg-ink-900 text-ivory-50' : 'text-ink-600 hover:text-ink-900'">{{ $guestSide->label($wedding) }}</button>
                                    </form>
                                @endforeach
                                @foreach ($wedding->hosts as $host)
                                    <form method="POST" action="{{ route('couple.guests.side', $guest) }}" x-on:submit.prevent="toggleHost({{ $host->id }})">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="host" value="{{ $guest->host_id === $host->id ? '' : $host->id }}">
                                        <button class="rounded-full px-3 py-1 font-semibold transition" x-bind:disabled="saving"
                                                x-bind:class="host === {{ $host->id }} ? 'bg-ink-900 text-ivory-50' : 'text-ink-600 hover:text-ink-900'">{{ $host->name }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Suivi de l'invitation. --}}
                    <div class="flex gap-5 text-xs text-ink-500 lg:w-56">
                        <span class="flex items-center gap-1.5" :class="sent && 'text-sage-700'">
                            <span class="h-2 w-2 rounded-full" :class="sent ? 'bg-sage-500' : 'bg-ivory-300'"></span>
                            <span x-text="sent ? 'Envoyée' : 'Non envoyée'">{{ $guest->invitation_sent_at ? 'Envoyée' : 'Non envoyée' }}</span>
                        </span>
                        <span @class(['flex items-center gap-1.5', 'text-sage-700' => $guest->invitation_opened_at])>
                            <span @class(['h-2 w-2 rounded-full', 'bg-sage-500' => $guest->invitation_opened_at, 'bg-ivory-300' => ! $guest->invitation_opened_at])></span>
                            {{ $guest->invitation_opened_at ? 'Ouverte' : 'Non ouverte' }}
                        </span>
                    </div>

                    {{-- Actions. --}}
                    <div class="flex flex-wrap items-center gap-2" x-show="!confirmDelete">
                        {{-- Relance : invitation reçue, toujours pas de réponse. --}}
                        @if ($guest->rsvp_status === RsvpStatus::EnAttente && $guest->invitation_sent_at && ! $isOver)
                            <a href="{{ route('couple.guests.whatsapp', [$guest, 'type' => WhatsAppMessage::RELANCE]) }}" target="_blank" rel="noopener"
                               x-data="{ reminded: @js((bool) $guest->reminder_sent_at) }"
                               x-on:click.prevent="$store.wa.send({ phone: @js(PhoneNumber::forWhatsApp($guest->phone)), text: @js(WhatsAppMessage::render($guest, $wedding, WhatsAppMessage::RELANCE)), markUrl: @js(route('couple.guests.sent', [$guest, 'type' => WhatsAppMessage::RELANCE])), onSent: () => reminded = true })"
                               class="inline-flex items-center justify-center gap-1.5 rounded-full border border-amber-500/40 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-700 hover:bg-amber-500/10"
                               title="{{ $guest->reminder_sent_at ? 'Dernière relance le '.$guest->reminder_sent_at->translatedFormat('j F') : 'Envoyer un petit rappel' }}">
                                <span x-text="reminded ? 'Relancer encore' : 'Relancer'">{{ $guest->reminder_sent_at ? 'Relancer encore' : 'Relancer' }}</span>
                            </a>
                        @endif
                        {{-- Sans JavaScript, le lien passe par le serveur ; sinon, choix de l'application (WhatsApp / Business). --}}
                        <a href="{{ route('couple.guests.whatsapp', $guest) }}" target="_blank" rel="noopener"
                           x-on:click.prevent="$store.wa.send({ phone: @js(PhoneNumber::forWhatsApp($guest->phone)), text: @js(WhatsAppMessage::render($guest, $wedding)), markUrl: @js(route('couple.guests.sent', $guest)), onSent: () => sent = true })"
                           class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-[#1F8F55] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#187446] sm:flex-none">
                            <span class="inline-block h-4 w-4 [&>svg]:h-full [&>svg]:w-full">@include('invitation.partials.whatsapp-icon')</span>
                            <span x-text="sent ? 'Renvoyer' : 'Envoyer'">{{ $guest->invitation_sent_at ? 'Renvoyer' : 'Envoyer' }}</span>
                        </a>
                        <button type="button" title="Copier le lien de l'invitation"
                                class="rounded-full border border-ivory-300 px-3 py-2.5 text-sm text-ink-600 hover:border-gold-400"
                                x-on:click="navigator.clipboard.writeText(@js($guest->invitation_url)); copied = true; setTimeout(() => copied = false, 1800)">
                            <span x-show="!copied">Lien</span><span x-show="copied" x-cloak>Copié ✓</span>
                        </button>
                        @if ($canComplete && $guest->seats() > 1 && $guest->arrivedPeople() === 0)
                            <a href="{{ route('couple.guests.split', $guest) }}" class="rounded-full border border-ivory-300 px-3 py-2.5 text-sm text-ink-600 hover:border-gold-400" title="Faire plusieurs invitations avec ces {{ $guest->seats() }} places">Scinder</a>
                        @endif
                        @if ($canManage)
                        <a href="{{ route('couple.guests.edit', $guest) }}" class="rounded-full border border-ivory-300 px-3 py-2.5 text-sm text-ink-600 hover:border-gold-400">Modifier</a>
                        <button type="button" x-on:click="confirmDelete = true" class="rounded-full px-3 py-2.5 text-sm text-clay-700 hover:bg-clay-50" title="Supprimer">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.44c-.8.08-1.58.18-2.36.3a.75.75 0 1 0 .22 1.49l.15-.02.84 10.52A2.75 2.75 0 0 0 7.59 19h4.82a2.75 2.75 0 0 0 2.74-2.52l.84-10.52.15.02a.75.75 0 0 0 .22-1.49c-.78-.12-1.57-.22-2.36-.3v-.44A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.67.03 2.5.08v-.33c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.33C8.33 4.03 9.16 4 10 4Z" clip-rule="evenodd"/></svg>
                        </button>
                        @endif
                    </div>
                    @if ($canManage)
                    {{-- Confirmation de suppression (sans fenêtre du navigateur). --}}
                    <form method="POST" action="{{ route('couple.guests.destroy', $guest) }}" class="flex flex-wrap items-center gap-2" x-show="confirmDelete" x-cloak>
                        @csrf
                        @method('DELETE')
                        <span class="text-sm text-ink-600">Mettre {{ $guest->display_name }} à la corbeille ? <span class="text-ink-400">(restaurable pendant 30 jours)</span></span>
                        <button class="rounded-full bg-clay-500 px-4 py-2 text-sm font-semibold text-white">Supprimer</button>
                        <button type="button" x-on:click="confirmDelete = false" class="rounded-full px-3 py-2 text-sm text-ink-600">Annuler</button>
                    </form>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $guests->links() }}</div>
    @endif

    <x-whatsapp-picker />
</x-app-layout>
