{{--
    Fiche d'un mariage (admin, couple ou organisateur), en sections
    enregistrées séparément : informations, apparence, programme, contenus,
    médias, accès.
--}}
@php
    use App\Enums\EventType;
    use App\Enums\WeddingPlan;
    use App\Support\PhoneNumber;

    $viewer = Auth::user();
    $back = match (true) {
        $viewer->isAdmin() => [route('admin.dashboard'), 'Tous les mariages'],
        $viewer->isOrganizer() => [route('organizer.dashboard'), 'Mes mariages'],
        default => [route('couple.dashboard'), 'Mon tableau de bord'],
    };
    $section = session('section');
    $colors = $wedding->custom_colors ?? [];
    $textarea = 'mt-2 block w-full rounded-xl border-ivory-300 text-ink-900 focus:border-gold-400 focus:ring-4 focus:ring-gold-100';
    $credentials = session('credentials');
    $nav = ['informations' => 'Informations', 'apparence' => 'Apparence', 'programme' => 'Programme', 'contenus' => 'Contenus', 'medias' => 'Médias', 'acces' => 'Accès'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ $back[0] }}" class="text-sm font-semibold text-gold-700 hover:underline">← {{ $back[1] }}</a>
        <div class="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="font-serif text-5xl font-medium text-ink-900">{{ $wedding->groom_name }} <span class="italic text-gold-600">&amp;</span> {{ $wedding->bride_name }}</h1>
                @if ($wedding->label && $wedding->label !== 'Mariage')
                    <p class="mt-2 inline-flex rounded-full bg-gold-100 px-3 py-1 text-sm font-semibold text-gold-700">{{ $wedding->label }}</p>
                @endif
                <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-ink-500">
                    <span>{{ ucfirst($wedding->wedding_date->translatedFormat('l j F Y')) }}</span>
                    <span @class(['pill', 'bg-sage-50 text-sage-700' => $wedding->is_active, 'bg-ivory-100 text-ink-500' => ! $wedding->is_active])>{{ $wedding->is_active ? 'En ligne' : 'Désactivé' }}</span>
                    @if ($wedding->isPaid())
                        <span class="pill bg-gold-100 text-gold-700">Formule {{ $wedding->plan->label() }}</span>
                    @endif
                    <span class="text-sm">{{ $stats['total'] }} invités · {{ $stats['confirmed'] }} confirmés · {{ $stats['expected_people'] }} personnes attendues</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-3 self-start">
            @if (auth()->user()->can('administer', $wedding) && (! $wedding->label || $wedding->label === 'Mariage'))
                {{-- Réception à part : une carte simple avec billet QR, liste et accueil séparés. --}}
                <form method="POST" action="{{ route('admin.weddings.reception', $wedding) }}" x-data="{ open: false }" class="relative">
                    @csrf
                    <button type="button" x-on:click="open = !open" class="inline-flex items-center gap-2 rounded-full border border-ivory-300 bg-white px-6 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                        Créer une réception
                    </button>
                    <div x-show="open" x-cloak x-transition @click.outside="open = false" class="absolute right-0 z-20 mt-2 w-80 rounded-2xl border border-ivory-200 bg-white p-5 text-left shadow-lift">
                        <p class="text-sm text-ink-600">Un événement envoyé à part : même couple et même style, une carte simple avec le billet QR, sa propre liste et son propre accueil.</p>
                        <label for="reception-label" class="mt-4 block text-xs font-semibold uppercase tracking-[0.16em] text-ink-500">Nom affiché</label>
                        <input id="reception-label" name="label" value="Réception" maxlength="40" class="mt-2 w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100">
                        <button class="mt-4 w-full rounded-full bg-ink-900 px-5 py-2.5 text-sm font-semibold text-ivory-50 hover:bg-ink-800">Créer</button>
                    </div>
                </form>
            @endif
            @can('administer', $wedding)
                <form method="POST" action="{{ route('admin.weddings.manage', $wedding) }}">
                    @csrf
                    <button class="inline-flex items-center gap-2 rounded-full border border-ivory-300 bg-white px-6 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">Gérer les invités</button>
                </form>
            @endcan
            <a href="{{ route('weddings.preview', $wedding) }}" target="_blank" class="inline-flex items-center gap-2 self-start rounded-full bg-ink-900 px-6 py-3 text-sm font-semibold text-ivory-50 shadow-soft hover:bg-ink-800">
                Voir l'aperçu
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M11 3a1 1 0 1 0 0 2h2.59l-6.3 6.3a1 1 0 1 0 1.42 1.4L15 6.42V9a1 1 0 1 0 2 0V4a1 1 0 0 0-1-1h-5Z"/><path d="M5 5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-3a1 1 0 1 0-2 0v3H5V7h3a1 1 0 0 0 0-2H5Z"/></svg>
            </a>
            </div>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-clay-50 px-5 py-4 text-sm font-medium text-clay-700">Certaines informations sont à corriger : voir ci-dessous.</div>
    @endif

    {{--
        Kit du jour J (équipe) : ce qu'on transmet le plus souvent, en haut de
        la fiche, avec l'envoi en un geste sur WhatsApp.
    --}}
    @can('manageCoupleAccount', $wedding)
        @php
            $checkinMessage = "Bonjour ! Voici l'accès à l'accueil des invités du mariage de {$wedding->couple_names}.\n"
                ."Lien : {$wedding->checkin_url}\nCode PIN : {$wedding->checkin_pin}\n"
                .'Ouvrez le lien le jour J, saisissez le code, puis scannez les QR codes des invités.';
            $coupleAccess = $wedding->user
                ? "Bonjour {$wedding->couple_names} ! Voici votre espace OuiDay pour envoyer vos invitations et suivre les réponses.\n\n"
                    .'Connexion : '.route('login')."\nE-mail : {$wedding->user->email}\nMot de passe : celui que nous vous avons transmis (si vous ne l'avez plus, répondez-nous ici)."
                : null;
        @endphp
        <section class="mb-8 grid gap-4 lg:grid-cols-2" aria-label="Kit du jour J">
            <div class="card flex flex-col gap-5 p-6 sm:flex-row sm:items-center" x-data="{ copied: false }">
                <div class="flex-1">
                    <p class="eyebrow">Accueil du jour J</p>
                    <p class="mt-2 break-all text-sm text-ink-500">{{ $wedding->checkin_url }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="https://wa.me/?text={{ rawurlencode($checkinMessage) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-[#1F8F55] px-4 py-2 text-sm font-semibold text-white">
                            @include('partials.whatsapp-icon', ['class' => 'h-4 w-4'])
                            Envoyer à l'accueil
                        </a>
                        <button type="button" class="rounded-full border border-ivory-300 px-4 py-2 text-sm font-semibold text-ink-800 hover:border-gold-400"
                                x-on:click="navigator.clipboard.writeText(@js($checkinMessage)); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-show="!copied">Copier</span><span x-show="copied" x-cloak>Copié</span>
                        </button>
                        <a href="{{ $wedding->checkin_url }}" target="_blank" class="px-2 py-2 text-sm font-semibold text-gold-700 hover:underline">Ouvrir</a>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl bg-ink-900 px-6 py-4 text-center text-ivory-50">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-gold-300">Code PIN</p>
                    <p class="mt-1 font-mono text-3xl tracking-[0.25em]">{{ $wedding->checkin_pin }}</p>
                </div>
            </div>

            <div class="card flex flex-col justify-center p-6" x-data="{ copied: false }">
                <p class="eyebrow">Accès des mariés</p>
                @if ($wedding->user)
                    <p class="mt-2 text-sm text-ink-600">{{ $wedding->user->email }}@if ($wedding->user->phone) · {{ PhoneNumber::format($wedding->user->phone) }}@endif</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="https://wa.me/{{ PhoneNumber::forWhatsApp($wedding->user->phone) ?? '' }}?text={{ rawurlencode($coupleAccess) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-[#1F8F55] px-4 py-2 text-sm font-semibold text-white">
                            @include('partials.whatsapp-icon', ['class' => 'h-4 w-4'])
                            Envoyer l'accès aux mariés
                        </a>
                        <button type="button" class="rounded-full border border-ivory-300 px-4 py-2 text-sm font-semibold text-ink-800 hover:border-gold-400"
                                x-on:click="navigator.clipboard.writeText(@js($coupleAccess)); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-show="!copied">Copier</span><span x-show="copied" x-cloak>Copié</span>
                        </button>
                        <a href="#acces" class="px-2 py-2 text-sm font-semibold text-gold-700 hover:underline">Nouveau mot de passe</a>
                    </div>
                @else
                    <p class="mt-2 text-sm text-ink-500">Les mariés n'ont pas encore d'accès.</p>
                    <a href="#acces" class="mt-4 inline-flex self-start rounded-full bg-ink-900 px-4 py-2 text-sm font-semibold text-ivory-50">Créer leur accès</a>
                @endif
            </div>
        </section>
    @endcan

    <div class="lg:grid lg:grid-cols-[13rem_1fr] lg:gap-10">
        {{-- Navigation entre les sections. --}}
        <nav class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] lg:sticky lg:top-24 lg:mx-0 lg:mb-0 lg:flex-col lg:self-start lg:px-0 [&::-webkit-scrollbar]:hidden">
            @foreach ($nav as $id => $label)
                <a href="#{{ $id }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold text-ink-600 ring-1 ring-ivory-200 transition hover:bg-white hover:text-ink-900 lg:rounded-xl lg:ring-0">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="space-y-8">
            {{-- ============ Informations ============ --}}
            <form id="informations" data-section="informations" method="POST" action="{{ route('weddings.info', $wedding) }}" class="card scroll-mt-24 p-6 sm:p-8">
                @csrf @method('PUT')
                <p class="eyebrow">Informations</p>
                <h2 class="mt-1 font-serif text-3xl text-ink-900">Les mariés et la date</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                    @foreach ([['groom_name', 'Prénom du marié'], ['bride_name', 'Prénom de la mariée'], ['groom_family', 'Famille du marié'], ['bride_family', 'Famille de la mariée']] as [$field, $label])
                        <div>
                            <x-input-label :for="$field" :value="$label" />
                            <x-text-input :id="$field" :name="$field" class="mt-2 block w-full" :value="old($field, $wedding->$field)" />
                            <x-input-error :messages="$errors->get($field)" class="mt-2" />
                        </div>
                    @endforeach
                    <div>
                        <x-input-label for="wedding_date" value="Date du mariage" />
                        <x-text-input id="wedding_date" name="wedding_date" type="date" class="mt-2 block w-full" :value="old('wedding_date', $wedding->wedding_date->format('Y-m-d'))" required />
                        <x-input-error :messages="$errors->get('wedding_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="city" value="Lieu affiché sous la date" />
                        <x-text-input id="city" name="city" class="mt-2 block w-full" maxlength="80" placeholder="Lomé · Togo" :value="old('city', $wedding->city)" />
                        <p class="mt-1.5 text-xs text-ink-400">Exemples : « Lomé · Togo », « Sokodé », « Paris · France ». Laissez vide pour ne rien afficher.</p>
                        <x-input-error :messages="$errors->get('city')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="rsvp_deadline" value="Réponses attendues jusqu'au" />
                        <x-text-input id="rsvp_deadline" name="rsvp_deadline" type="date" class="mt-2 block w-full" :value="old('rsvp_deadline', $wedding->rsvp_deadline?->format('Y-m-d'))" />
                        <p class="mt-1.5 text-xs text-ink-400">Après cette date, les invités ne peuvent plus répondre ni modifier leur réponse.</p>
                        <x-input-error :messages="$errors->get('rsvp_deadline')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="locale" value="Langue de l'invitation" />
                        <select id="locale" name="locale" class="mt-2 block w-full rounded-xl border-ivory-300 text-ink-900 focus:border-gold-400 focus:ring-4 focus:ring-gold-100">
                            <option value="fr" @selected(old('locale', $wedding->locale) === 'fr')>Français</option>
                            <option value="en" @selected(old('locale', $wedding->locale) === 'en')>Anglais</option>
                        </select>
                        <p class="mt-1.5 text-xs text-ink-400">Langue par défaut. Chaque invité peut avoir la sienne, et peut changer lui-même en haut de son invitation.</p>
                    </div>
                </div>
                <x-primary-button class="mt-8">Enregistrer</x-primary-button>
            </form>

            {{-- ============ Apparence (avec aperçu en direct) ============ --}}
            <form id="apparence" data-section="apparence" method="POST" action="{{ route('weddings.design', $wedding) }}" class="card scroll-mt-24 p-6 sm:p-8"
                  x-data="{
                      theme: @js(old('theme', $wedding->theme->value)),
                      layout: @js(old('layout', $wedding->layout->value)),
                      useAccent: @js((bool) old('use_accent', isset($colors['accent']))),
                      accent: @js(old('accent', $colors['accent'] ?? '#B08D4A')),
                      useBg: @js((bool) old('use_background', isset($colors['background']))),
                      bg: @js(old('background', $colors['background'] ?? '#0B2E24')),
                      base: @js(route('weddings.preview', $wedding)),
                      src: '',
                      timer: null,
                      refresh() {
                          clearTimeout(this.timer);
                          this.timer = setTimeout(() => {
                              const p = new URLSearchParams({ theme: this.theme, layout: this.layout });
                              if (this.useAccent) p.set('accent', this.accent);
                              if (this.useBg) p.set('background', this.bg);
                              if (!this.useAccent && !this.useBg) p.set('accent', '');
                              this.src = this.base + '?' + p.toString();
                          }, 350);
                      },
                  }"
                  x-init="refresh(); $watch('theme', () => refresh()); $watch('layout', () => refresh()); $watch('useAccent', () => refresh()); $watch('accent', () => refresh()); $watch('useBg', () => refresh()); $watch('bg', () => refresh())">
                @csrf @method('PUT')
                <p class="eyebrow">Apparence</p>
                <h2 class="mt-1 font-serif text-3xl text-ink-900">Style, thème et couleurs</h2>

                <div class="mt-6 grid gap-8 xl:grid-cols-[1fr_20rem]">
                    <div class="space-y-8">
                        <div>
                            <x-input-label value="Style de l'invitation" />
                            <p class="mt-1 text-sm text-ink-500">La façon dont l'invitation se déroule. Chaque style fonctionne avec chaque thème.</p>
                            @include('weddings.partials.layout-picker', ['selected' => old('layout', $wedding->layout->value), 'model' => 'layout'])
                            <x-input-error :messages="$errors->get('layout')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label value="Thème" />
                            @include('weddings.partials.theme-picker', ['selected' => old('theme', $wedding->theme->value), 'model' => 'theme', 'grid' => 'sm:grid-cols-2 xl:grid-cols-3'])
                        </div>

                        <div>
                            <x-input-label value="Couleurs personnalisées (facultatif)" />
                            <p class="mt-1 text-sm text-ink-500">Pour un couple qui veut « ses » couleurs. Les nuances, le contraste et l'or des prénoms s'adaptent automatiquement.</p>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl border border-ivory-200 p-4">
                                    <label class="flex items-center gap-3 font-semibold text-ink-900">
                                        <input type="checkbox" name="use_accent" value="1" x-model="useAccent" class="h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                                        Couleur principale
                                    </label>
                                    <div class="mt-3 flex items-center gap-3" x-show="useAccent" x-cloak>
                                        <input type="color" x-model="accent" class="h-12 w-16 cursor-pointer rounded-lg border border-ivory-300 bg-white p-1">
                                        <input type="text" name="accent" x-model="accent" maxlength="7" class="w-28 rounded-xl border-ivory-300 font-mono text-sm uppercase focus:border-gold-400 focus:ring-gold-100">
                                    </div>
                                    <p class="mt-2 text-xs text-ink-400" x-show="!useAccent">L'or du thème est utilisé.</p>
                                    <x-input-error :messages="$errors->get('accent')" class="mt-2" />
                                </div>
                                <div class="rounded-2xl border border-ivory-200 p-4">
                                    <label class="flex items-center gap-3 font-semibold text-ink-900">
                                        <input type="checkbox" name="use_background" value="1" x-model="useBg" class="h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                                        Couleur de fond
                                    </label>
                                    <div class="mt-3 flex items-center gap-3" x-show="useBg" x-cloak>
                                        <input type="color" x-model="bg" class="h-12 w-16 cursor-pointer rounded-lg border border-ivory-300 bg-white p-1">
                                        <input type="text" name="background" x-model="bg" maxlength="7" class="w-28 rounded-xl border-ivory-300 font-mono text-sm uppercase focus:border-gold-400 focus:ring-gold-100">
                                    </div>
                                    <p class="mt-2 text-xs text-ink-400" x-show="!useBg">Le fond du thème est utilisé.</p>
                                    <x-input-error :messages="$errors->get('background')" class="mt-2" />
                                </div>
                            </div>
                            {{-- Suggestions de palettes prêtes. --}}
                            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-ink-500">
                                <span>Idées :</span>
                                @foreach ([['Bordeaux & or', '#C9A24A', '#3B0D1A'], ['Bleu nuit', '#D4B26A', '#0E1B33'], ['Lavande', '#9B7BB8', '#F6F1FA'], ['Terracotta', '#C0603F', '#FBF3EC'], ['Émeraude', '#D9AE45', '#0B2E24']] as [$label, $a, $b])
                                    <button type="button" class="inline-flex items-center gap-2 rounded-full border border-ivory-300 py-1 pl-1 pr-3 hover:border-gold-400"
                                            x-on:click="useAccent = true; accent = @js($a); useBg = true; bg = @js($b)">
                                        <span class="h-5 w-5 rounded-full ring-1 ring-black/10" style="background: linear-gradient(135deg, {{ $b }} 50%, {{ $a }} 50%)"></span>{{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <x-primary-button>Enregistrer l'apparence</x-primary-button>
                    </div>

                    {{-- Aperçu en direct, au format téléphone. --}}
                    <div class="xl:sticky xl:top-24 xl:self-start">
                        <p class="mb-2 text-center text-xs font-semibold uppercase tracking-[0.14em] text-ink-400">Aperçu en direct</p>
                        <div class="mx-auto w-[260px] rounded-[2.2rem] bg-ink-900 p-2.5 shadow-lift">
                            <div class="h-[500px] overflow-hidden rounded-[1.7rem] bg-ivory-100">
                                <iframe x-bind:src="src" title="Aperçu de l'invitation" class="h-[1000px] w-[480px] origin-top-left scale-[.5] border-0" loading="lazy"></iframe>
                            </div>
                        </div>
                        <p class="mt-2 text-center text-xs text-ink-400">Touchez l'enveloppe pour l'ouvrir.</p>
                    </div>
                </div>
            </form>

            {{-- ============ Programme ============ --}}
            <section id="programme" class="card scroll-mt-24 p-6 sm:p-8">
                <p class="eyebrow">Programme</p>
                <h2 class="mt-1 font-serif text-3xl text-ink-900">Les moments du mariage</h2>

                <div class="mt-6 space-y-3">
                    @forelse ($wedding->events as $event)
                        <details class="group rounded-2xl border border-ivory-200" @if (session('section') === 'programme' && $errors->any() && old('event_id') == $event->id) open @endif>
                            <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-4 gap-y-1 p-4">
                                <span class="w-36 text-sm font-semibold text-gold-700">{{ ucfirst($event->starts_at->translatedFormat('D j M · H\hi')) }}</span>
                                <span class="flex-1 font-semibold text-ink-900">{{ $event->title }} <span class="font-normal text-ink-500">· {{ $event->venue_name }}</span></span>
                                <span class="text-xs text-ink-400">{{ $event->guests_count }} invité(s)</span>
                                <span class="text-sm font-semibold text-ink-500 group-open:hidden">Modifier</span>
                            </summary>
                            <div class="border-t border-ivory-200 p-4">
                                <form method="POST" action="{{ route('weddings.events.update', [$wedding, $event]) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="event_id" value="{{ $event->id }}">
                                    @include('weddings.partials.event-fields', ['event' => $event])
                                    <div class="mt-5 flex flex-wrap items-center gap-3">
                                        <x-primary-button class="py-2.5">Enregistrer</x-primary-button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('weddings.events.destroy', [$wedding, $event]) }}" class="mt-3" x-data="{ sure: false }">
                                    @csrf @method('DELETE')
                                    <button type="button" x-show="!sure" x-on:click="sure = true" class="text-sm font-semibold text-clay-700 hover:underline">Retirer cet événement</button>
                                    <span x-show="sure" x-cloak class="flex flex-wrap items-center gap-3 text-sm">
                                        Retirer « {{ $event->title }} » du programme de tous les invités ?
                                        <button class="rounded-full bg-clay-500 px-4 py-1.5 font-semibold text-white">Retirer</button>
                                        <button type="button" x-on:click="sure = false" class="text-ink-500">Annuler</button>
                                    </span>
                                </form>
                            </div>
                        </details>
                    @empty
                        <p class="rounded-2xl bg-ivory-100 px-5 py-4 text-sm text-ink-600">Aucun événement. Ajoutez la dot, la mairie, la cérémonie religieuse, la réception…</p>
                    @endforelse
                </div>

                <details class="mt-6 rounded-2xl bg-ivory-100/70 p-1" @if ($errors->any() && session('section') !== 'programme' && old('title') && ! old('event_id')) open @endif>
                    <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-4 py-3 font-semibold text-ink-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink-900 text-ivory-50">+</span>
                        Ajouter un événement
                    </summary>
                    <form method="POST" action="{{ route('weddings.events.store', $wedding) }}" class="p-4">
                        @csrf
                        @include('weddings.partials.event-fields', ['event' => null])
                        @if ($stats['total'] > 0)
                            <label class="mt-4 flex items-center gap-3 text-sm text-ink-600">
                                <input type="checkbox" name="invite_everyone" value="1" checked class="h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                                Y convier les {{ $stats['total'] }} invités déjà enregistrés
                            </label>
                        @endif
                        <x-primary-button class="mt-5">Ajouter au programme</x-primary-button>
                    </form>
                </details>
            </section>

            {{-- ============ Contenus ============ --}}
            <form id="contenus" data-section="contenus" method="POST" action="{{ route('weddings.content', $wedding) }}" class="card scroll-mt-24 space-y-6 p-6 sm:p-8">
                @csrf @method('PUT')
                <div>
                    <p class="eyebrow">Contenus</p>
                    <h2 class="mt-1 font-serif text-3xl text-ink-900">Les textes de l'invitation</h2>
                    <p class="mt-1 text-sm text-ink-500">Une section laissée vide n'apparaît pas sur l'invitation.</p>
                </div>

                <div x-data="{ greeting: @js(old('local_greeting', $wedding->local_greeting)) }">
                    <x-input-label for="local_greeting" value="Mot d'accueil en langue locale (facultatif)" />
                    <x-text-input id="local_greeting" name="local_greeting" x-model="greeting" class="mt-2 block w-full sm:w-96" maxlength="80" placeholder="Woezɔ !" />
                    <p class="mt-1.5 text-xs text-ink-400">Affiché en tête de l'invitation, en grand. Une touche d'émotion pour les aînés.</p>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        @foreach (['Woezɔ !' => 'Éwé · bienvenue', 'Mia woezɔ !' => 'Éwé · soyez les bienvenus', 'Akwaaba !' => 'Twi · bienvenue', 'Ẹ kú àbọ̀ !' => 'Yoruba · bienvenue', 'بارك الله لكما' => 'Arabe · qu\'Allah vous bénisse (thème Baraka)'] as $word => $hint)
                            <button type="button" x-on:click="greeting = @js($word)" class="rounded-full border border-ivory-300 px-3 py-1 text-ink-600 hover:border-gold-400" title="{{ $hint }}">{{ $word }} <span class="text-ink-400">· {{ $hint }}</span></button>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('local_greeting')" class="mt-2" />
                </div>
                @php
                    $blessingPresets = [
                        'Coran · Ar-Rûm' => ['Et parmi Ses signes, Il a créé de vous, pour vous, des épouses pour que vous viviez en tranquillité avec elles, et Il a mis entre vous de l\'affection et de la bonté.', 'Sourate Ar-Rûm · 30:21'],
                        'Bible · Ecclésiaste' => ['La corde à trois fils ne se rompt pas facilement.', 'Ecclésiaste 4:12'],
                        'Bible · Ruth' => ['Où tu iras j\'irai, où tu demeureras je demeurerai ; ton peuple sera mon peuple, et ton Dieu sera mon Dieu.', 'Ruth 1:16'],
                    ];
                    $hijriPreview = (clone $wedding)->forceFill(['show_hijri_date' => true])->hijriDate();
                @endphp
                <div x-data="{ text: @js(old('blessing_text', $wedding->blessing_text)), source: @js(old('blessing_source', $wedding->blessing_source)) }">
                    <x-input-label for="blessing_text" value="Verset ou bénédiction (facultatif)" />
                    <textarea id="blessing_text" name="blessing_text" rows="3" x-model="text" maxlength="600" class="{{ $textarea }}" placeholder="Un verset, une prière ou un proverbe qui vous est cher"></textarea>
                    <x-text-input id="blessing_source" name="blessing_source" x-model="source" class="mt-2 block w-full sm:w-96" maxlength="120" placeholder="Source (ex : Sourate Ar-Rûm · 30:21)" />
                    <p class="mt-1.5 text-xs text-ink-400">Affiché en citation sur la carte personnelle de chaque invité, juste avant votre message.</p>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        @foreach ($blessingPresets as $label => [$presetText, $presetSource])
                            <button type="button" x-on:click="text = @js($presetText); source = @js($presetSource)" class="rounded-full border border-ivory-300 px-3 py-1 text-ink-600 hover:border-gold-400">{{ $label }}</button>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('blessing_text')" class="mt-2" />
                    <x-input-error :messages="$errors->get('blessing_source')" class="mt-2" />
                </div>
                <label class="flex items-start gap-3 rounded-2xl border border-ivory-200 p-5">
                    <input type="checkbox" name="show_hijri_date" value="1" @checked(old('show_hijri_date', $wedding->show_hijri_date)) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                    <span><span class="block font-semibold text-ink-900">Date hégirienne</span><span class="text-sm text-ink-500">Affiche « {{ $hijriPreview }} » sous la date du mariage (calendrier Umm al-Qura). Selon l'observation de la lune, la date locale peut différer d'un jour : vérifiez-la avec votre imam.</span></span>
                </label>
                <div>
                    <x-input-label for="welcome_message" value="Message de bienvenue" />
                    <textarea id="welcome_message" name="welcome_message" rows="3" class="{{ $textarea }}" placeholder="C'est avec une immense joie que nous vous invitons…">{{ old('welcome_message', $wedding->welcome_message) }}</textarea>
                    <x-input-error :messages="$errors->get('welcome_message')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="love_story" value="Notre histoire" />
                    <textarea id="love_story" name="love_story" rows="6" class="{{ $textarea }}" placeholder="Comment tout a commencé… (laissez une ligne vide entre deux paragraphes)">{{ old('love_story', $wedding->love_story) }}</textarea>
                    <x-input-error :messages="$errors->get('love_story')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="practical_info" value="Infos pratiques (une par ligne)" />
                    <textarea id="practical_info" name="practical_info" rows="4" class="{{ $textarea }}" placeholder="Parking gardé à l'hôtel&#10;Réception réservée aux adultes">{{ old('practical_info', $wedding->practical_info) }}</textarea>
                    <x-input-error :messages="$errors->get('practical_info')" class="mt-2" />
                </div>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="protocol_name" value="Contact du protocole" />
                        <x-text-input id="protocol_name" name="protocol_name" class="mt-2 block w-full" :value="old('protocol_name', $wedding->protocol_name)" placeholder="Edem" />
                    </div>
                    <div>
                        <x-input-label for="protocol_phone" value="WhatsApp du protocole" />
                        <x-text-input id="protocol_phone" name="protocol_phone" type="tel" class="mt-2 block w-full" :value="old('protocol_phone', PhoneNumber::format($wedding->protocol_phone))" placeholder="97 88 99 00" />
                        <x-input-error :messages="$errors->get('protocol_phone')" class="mt-2" />
                    </div>
                </div>

                <label class="flex items-start gap-3 rounded-2xl border border-ivory-200 p-5">
                    <input type="checkbox" name="guestbook_enabled" value="1" @checked(old('guestbook_enabled', $wedding->guestbook_enabled)) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                    <span><span class="block font-semibold text-ink-900">Livre d'or</span><span class="text-sm text-ink-500">Les invités confirmés peuvent rendre leur mot visible des autres invités (avec leur accord).</span></span>
                </label>

                <label class="flex items-start gap-3 rounded-2xl border border-ivory-200 p-5">
                    <input type="checkbox" name="album_enabled" value="1" @checked(old('album_enabled', $wedding->album_enabled)) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                    <span><span class="block font-semibold text-ink-900">Album photo partagé</span><span class="text-sm text-ink-500">Le jour J et après, les invités déposent leurs photos depuis leur invitation ou le QR code posé sur les tables.</span></span>
                </label>

                <label class="flex items-start gap-3 rounded-2xl border border-ivory-200 p-5">
                    <input type="checkbox" name="voice_blessings_enabled" value="1" @checked(old('voice_blessings_enabled', $wedding->voice_blessings_enabled)) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                    <span><span class="block font-semibold text-ink-900">Bénédictions vocales</span><span class="text-sm text-ink-500">Un bouton micro sur l'invitation : chaque invité vous laisse une minute de bénédiction, dans la langue de son choix. Vous seuls l'écoutez.</span></span>
                </label>

                <label class="flex items-start gap-3 rounded-2xl border border-ivory-200 p-5">
                    <input type="checkbox" name="quiz_enabled" value="1" @checked(old('quiz_enabled', $wedding->quiz_enabled)) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                    <span><span class="block font-semibold text-ink-900">Jeu des mariés</span><span class="text-sm text-ink-500">Un quiz sur votre couple, projeté dans la salle pendant l'attente. Les invités répondent depuis leur invitation. Questions à préparer dans « Plus › Jeu des mariés ».</span></span>
                </label>

                <div>
                    <x-input-label for="thank_you_message" value="Message de remerciement (après le mariage)" />
                    <textarea id="thank_you_message" name="thank_you_message" rows="3" class="{{ $textarea }}" placeholder="Merci d'avoir fait de ce jour le plus beau de notre vie…">{{ old('thank_you_message', $wedding->thank_you_message) }}</textarea>
                    <p class="mt-1.5 text-xs text-ink-400">Le lendemain du mariage, l'invitation se transforme : ce mot s'affiche en tête, avec l'album photo.</p>
                    <x-input-error :messages="$errors->get('thank_you_message')" class="mt-2" />
                </div>

                <x-primary-button>Enregistrer les contenus</x-primary-button>
            </form>

            {{-- ============ Médias ============ --}}
            <form id="medias" data-section="medias" method="POST" action="{{ route('weddings.media', $wedding) }}" enctype="multipart/form-data" class="card scroll-mt-24 p-6 sm:p-8">
                @csrf
                <p class="eyebrow">Médias</p>
                <h2 class="mt-1 font-serif text-3xl text-ink-900">Photo et musique</h2>

                <div class="mt-6 grid gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-ivory-200 p-5">
                        <p class="font-semibold text-ink-900">Photo de couverture</p>
                        <p class="text-sm text-ink-500">Affichée dans l'aperçu du lien quand il est partagé sur WhatsApp. Recadrée et allégée automatiquement.</p>
                        @if ($wedding->cover_photo_url)
                            <img src="{{ $wedding->cover_photo_url }}" alt="" class="mt-4 aspect-[1200/630] w-full rounded-xl object-cover">
                            <label class="mt-3 flex items-center gap-2 text-sm text-clay-700"><input type="checkbox" name="remove_cover" value="1" class="rounded border-ivory-300 text-clay-500"> Retirer la photo</label>
                        @endif
                        <input type="file" name="cover_photo" accept="image/jpeg,image/png,image/webp" class="mt-4 block w-full text-sm text-ink-600 file:mr-4 file:rounded-full file:border-0 file:bg-ink-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ivory-50">
                        <x-input-error :messages="$errors->get('cover_photo')" class="mt-2" />
                    </div>
                    <div class="rounded-2xl border border-ivory-200 p-5">
                        <p class="font-semibold text-ink-900">Musique de fond</p>
                        <p class="text-sm text-ink-500">Jamais en lecture automatique : l'invité l'active d'un bouton. MP3 de préférence, 8 Mo maximum.</p>
                        @if ($wedding->music_url)
                            <audio controls preload="none" src="{{ $wedding->music_url }}" class="mt-4 w-full"></audio>
                            <label class="mt-3 flex items-center gap-2 text-sm text-clay-700"><input type="checkbox" name="remove_music" value="1" class="rounded border-ivory-300 text-clay-500"> Retirer la musique</label>
                        @endif
                        <input type="file" name="music_file" accept="audio/mpeg,audio/mp4,audio/aac,audio/ogg,.mp3,.m4a" class="mt-4 block w-full text-sm text-ink-600 file:mr-4 file:rounded-full file:border-0 file:bg-ink-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ivory-50">
                        <x-input-error :messages="$errors->get('music_file')" class="mt-2" />
                    </div>
                </div>
                <x-primary-button class="mt-6">Enregistrer les médias</x-primary-button>
            </form>

            {{-- ============ Accès ============ --}}
            <section id="acces" class="card scroll-mt-24 space-y-8 p-6 sm:p-8">
                <div>
                    <p class="eyebrow">Accès</p>
                    <h2 class="mt-1 font-serif text-3xl text-ink-900">{{ $viewer->isCouple() ? 'Formule et accueil du jour J' : 'Compte du couple et accueil' }}</h2>
                </div>

                {{-- Identifiants à transmettre (affichés une seule fois). --}}
                @if ($credentials)
                    @php
                        $loginMessage = "Bonjour {$wedding->couple_names} ! Votre espace OuiDay est prêt 💍\n\n"
                            ."Connexion : ".route('login')."\nE-mail : {$credentials['email']}\nMot de passe : {$credentials['password']}\n\n"
                            .'Vous pourrez y ajouter vos invités et suivre leurs réponses.';
                    @endphp
                    <div class="rounded-2xl bg-ink-900 p-6 text-ivory-50" x-data="{ copied: false }">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-300">À transmettre au couple · affiché une seule fois</p>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div><dt class="text-xs text-ivory-200/60">E-mail</dt><dd class="mt-1 font-semibold">{{ $credentials['email'] }}</dd></div>
                            <div><dt class="text-xs text-ivory-200/60">Mot de passe</dt><dd class="mt-1 font-mono text-xl tracking-widest text-gold-300">{{ $credentials['password'] }}</dd></div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a href="https://wa.me/{{ PhoneNumber::forWhatsApp($credentials['phone']) ?? '' }}?text={{ rawurlencode($loginMessage) }}" target="_blank" rel="noopener" class="rounded-full bg-[#1F8F55] px-5 py-2.5 text-sm font-semibold text-white">Envoyer au couple sur WhatsApp</a>
                            <button type="button" class="rounded-full border border-white/20 px-5 py-2.5 text-sm font-semibold" x-on:click="navigator.clipboard.writeText(@js($loginMessage)); copied = true">
                                <span x-show="!copied">Copier le message</span><span x-show="copied" x-cloak>Copié ✓</span>
                            </button>
                        </div>
                    </div>
                @endif

                <div class="grid gap-6 lg:grid-cols-2">
                    {{-- Compte du couple (créé par l'admin ou l'organisateur). --}}
                    @can('manageCoupleAccount', $wedding)
                    <div class="rounded-2xl border border-ivory-200 p-5">
                        <p class="font-semibold text-ink-900">Compte du couple</p>
                        @if ($wedding->user)
                            <p class="mt-2 text-sm text-ink-600">{{ $wedding->user->name }}<br><span class="text-ink-500">{{ $wedding->user->email }}</span>@if ($wedding->user->phone)<br><span class="text-ink-500">{{ PhoneNumber::format($wedding->user->phone) }}</span>@endif</p>
                            <form method="POST" action="{{ route('weddings.couple-account.reset', $wedding) }}" class="mt-4" x-data="{ sure: false }">
                                @csrf
                                <button type="button" x-show="!sure" x-on:click="sure = true" class="rounded-full border border-ivory-300 px-4 py-2 text-sm font-semibold text-ink-800 hover:border-gold-400">Générer un nouveau mot de passe</button>
                                <span x-show="sure" x-cloak class="flex flex-wrap items-center gap-3 text-sm">
                                    L'ancien mot de passe ne fonctionnera plus.
                                    <button class="rounded-full bg-ink-900 px-4 py-1.5 font-semibold text-ivory-50">Confirmer</button>
                                    <button type="button" x-on:click="sure = false" class="text-ink-500">Annuler</button>
                                </span>
                            </form>
                        @else
                            <p class="mt-1 text-sm text-ink-500">Le couple n'a pas encore d'accès. Un mot de passe sera généré automatiquement.</p>
                            <form method="POST" action="{{ route('weddings.couple-account.store', $wedding) }}" class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <x-input-label for="name" value="Nom du compte" />
                                    <x-text-input id="name" name="name" class="mt-2 block w-full" :value="old('name', $wedding->couple_names)" required />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="email" value="E-mail de connexion" />
                                    <x-text-input id="email" name="email" type="email" class="mt-2 block w-full" :value="old('email')" required />
                                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="phone" value="WhatsApp du couple" />
                                    <x-text-input id="phone" name="phone" type="tel" class="mt-2 block w-full" :value="old('phone')" placeholder="90 11 22 33" />
                                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                                </div>
                                <x-primary-button>Créer le compte</x-primary-button>
                            </form>
                        @endif
                    </div>
                    @endcan

                    {{-- Mise en ligne et accueil. --}}
                    <form method="POST" action="{{ route('weddings.access', $wedding) }}" data-section="acces" class="rounded-2xl border border-ivory-200 p-5">
                        @csrf @method('PUT')
                        @can('administer', $wedding)
                            <label class="mb-6 flex items-start gap-3">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $wedding->is_active)) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                                <span><span class="block font-semibold text-ink-900">Invitation en ligne</span><span class="text-sm text-ink-500">Désactivée, les liens des invités et l'accueil ne fonctionnent plus.</span></span>
                            </label>
                        @endcan

                        <div>
                            <x-input-label for="checkin_pin" value="Code PIN de l'accueil (jour J)" />
                            <x-text-input id="checkin_pin" name="checkin_pin" inputmode="numeric" maxlength="6" class="mt-2 block w-40 text-center font-mono text-2xl tracking-[0.3em]" :value="old('checkin_pin', $wedding->checkin_pin)" required />
                            <x-input-error :messages="$errors->get('checkin_pin')" class="mt-2" />
                            <p class="mt-2 text-sm text-ink-500">
                                Lien de l'accueil : <a href="{{ $wedding->checkin_url }}" target="_blank" class="break-all font-semibold text-gold-700 hover:underline">{{ $wedding->checkin_url }}</a><br>
                                {{ $checkin['people_in'] }} / {{ $checkin['expected_people'] }} personnes entrées.
                            </p>
                        </div>

                        <x-primary-button class="mt-6">Enregistrer</x-primary-button>
                    </form>
                </div>

                {{-- Formule activée à la main (paiement en espèces, formule offerte) : admin. --}}
                @can('administer', $wedding)
                    <form method="POST" action="{{ route('admin.weddings.plan', $wedding) }}" class="rounded-2xl bg-ivory-100/70 p-5">
                        @csrf @method('PUT')
                        <p class="font-semibold text-ink-900">Formule · encaissement manuel</p>
                        <p class="mt-1 text-sm text-ink-500">
                            Actuellement : {{ $wedding->isPaid() ? $wedding->plan->label().' (depuis le '.$wedding->paid_at->translatedFormat('j F Y').')' : 'aucun règlement enregistré' }}.
                            Pour garder la trace de ce que le couple vous a réglé (espèces, Mobile Money) ou d'une formule offerte.
                        </p>
                        <div class="mt-4 flex flex-wrap items-end gap-3">
                            <div>
                                <x-input-label for="plan" value="Formule" />
                                <select id="plan" name="plan" class="mt-2 rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100">
                                    @foreach (WeddingPlan::cases() as $plan)
                                        <option value="{{ $plan->value }}" @selected($wedding->plan === $plan)>{{ $plan->label() }} · {{ $plan->formattedPrice() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="amount" value="Montant reçu (FCFA)" />
                                <x-text-input id="amount" name="amount" type="number" min="0" class="mt-2 block w-40" placeholder="Prix de la formule" />
                            </div>
                            <x-primary-button>Activer</x-primary-button>
                        </div>
                        <x-input-error :messages="$errors->get('plan')" class="mt-2" />
                    </form>
                @endcan
            </section>
        </div>
    </div>
    {{--
        Chaque partie s'enregistre séparément : on signale ce qui n'est pas
        encore enregistré, et le navigateur prévient avant de le perdre.
    --}}
    <div data-unsaved hidden class="fixed inset-x-4 bottom-4 z-40 mx-auto flex max-w-xl items-center gap-3 rounded-2xl bg-ink-900 px-5 py-4 text-sm text-ivory-50 shadow-lift sm:bottom-6" role="status" aria-live="polite">
        <span class="h-2 w-2 shrink-0 rounded-full bg-gold-400"></span>
        <p>Non enregistré : <strong class="font-semibold text-gold-200" data-unsaved-list></strong>. Cliquez sur « Enregistrer » dans cette partie.</p>
    </div>
    <script>
        (() => {
            const labels = @js($nav);
            const banner = document.querySelector('[data-unsaved]');
            const dirty = new Set();
            let submitting = null;

            const render = () => {
                banner.hidden = !dirty.size;
                banner.querySelector('[data-unsaved-list]').textContent = [...dirty].map((id) => labels[id] || id).join(', ');
                document.querySelectorAll('nav a[href^="#"]').forEach((link) => {
                    link.classList.toggle('text-gold-700', dirty.has(link.getAttribute('href').slice(1)));
                });
            };

            document.querySelectorAll('form[data-section]').forEach((form) => {
                const mark = () => { dirty.add(form.dataset.section); render(); };
                form.addEventListener('input', mark);
                form.addEventListener('change', mark);
                form.addEventListener('submit', () => { submitting = form.dataset.section; });
            });

            window.addEventListener('beforeunload', (event) => {
                if ([...dirty].some((id) => id !== submitting)) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        })();
    </script>
</x-app-layout>
