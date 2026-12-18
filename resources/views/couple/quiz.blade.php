{{-- Jeu des mariés, côté couple : activation, questions, écran de la salle, classement. --}}
@php
    use App\Enums\QuizPhase;

    $groom = $wedding->groom_name;
    $bride = $wedding->bride_name;
    // Idées de questions : celles en « qui » proposent déjà les deux prénoms.
    $suggestions = [
        ['Où se sont-ils rencontrés ?', []],
        ['Qui a fait le premier pas ?', [$groom, $bride]],
        ['Qui a dit « je t\'aime » en premier ?', [$groom, $bride]],
        ['Qui est toujours en retard ?', [$groom, $bride]],
        ['Qui cuisine le mieux ?', [$groom, $bride]],
        ['Depuis combien de temps sont-ils ensemble ?', ['Moins de 2 ans', '2 à 5 ans', '5 à 10 ans', 'Plus de 10 ans']],
        ['Où a eu lieu leur premier rendez-vous ?', []],
        ['Quel est le plat préféré de '.$bride.' ?', ['Fufu', 'Akoumé', 'Riz au gras', 'Attiéké']],
        ['Qui a le dernier mot à la maison ?', [$groom, $bride]],
    ];
    $phaseLabel = match ($wedding->quiz_phase) {
        QuizPhase::Accueil => 'Pas encore commencée',
        QuizPhase::Fin => 'Terminée',
        default => 'En cours',
    };
    $hasAnswers = $questions->sum('answers_count') > 0;
@endphp
<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
            <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Le jeu <span class="italic text-gold-600">des mariés</span></h1>
            <p class="mt-2 max-w-2xl text-ink-500">Pendant que vos invités vous attendent, un quiz sur votre couple s'affiche sur le grand écran. Chacun répond depuis son invitation, table contre table. Plus on répond vite et juste, plus on gagne de points.</p>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-clay-50 px-5 py-4 text-sm font-medium text-clay-700">{{ $errors->first() }}</div>
    @endif

    {{-- Option au choix du couple. --}}
    <form method="POST" action="{{ route('couple.quiz.toggle') }}" class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        @csrf @method('PUT')
        <input type="hidden" name="enabled" value="{{ $wedding->quiz_enabled ? 0 : 1 }}">
        <div class="flex items-start gap-4">
            <span @class(['mt-1 flex h-3 w-3 shrink-0 rounded-full', 'bg-sage-500' => $wedding->quiz_enabled, 'bg-ivory-300' => ! $wedding->quiz_enabled])></span>
            <div>
                <p class="font-semibold text-ink-900">{{ $wedding->quiz_enabled ? 'Jeu activé' : 'Jeu désactivé' }}</p>
                <p class="text-sm text-ink-500">
                    {{ $wedding->quiz_enabled
                        ? 'Le jour J, la rubrique « Le jeu des mariés » apparaît sur l\'invitation de vos invités.'
                        : 'C\'est vous qui décidez : activez le jeu si vous voulez animer l\'attente de vos invités.' }}
                </p>
            </div>
        </div>
        <button @class([
            'shrink-0 rounded-full px-5 py-3 text-sm font-semibold transition',
            'border border-ivory-300 bg-white text-ink-800 hover:border-gold-400' => $wedding->quiz_enabled,
            'bg-ink-900 text-ivory-50 shadow-soft hover:bg-ink-800' => ! $wedding->quiz_enabled,
        ])>{{ $wedding->quiz_enabled ? 'Désactiver' : 'Activer le jeu' }}</button>
    </form>

    {{-- Quand se joue le jeu : le jour J sur grand écran, ou avant, en bas de l'invitation. --}}
    <form method="POST" action="{{ route('couple.quiz.mode') }}" class="card mb-6 p-5 sm:p-6">
        @csrf @method('PUT')
        <p class="font-semibold text-ink-900">Quand se joue le jeu ?</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (\App\Enums\QuizMode::cases() as $mode)
                <button name="mode" value="{{ $mode->value }}" @class([
                    'rounded-2xl border p-4 text-left transition',
                    'border-gold-400 bg-gold-100/60' => $wedding->quiz_mode === $mode,
                    'border-ivory-200 bg-white hover:border-gold-300' => $wedding->quiz_mode !== $mode,
                ])>
                    <span class="block font-semibold text-ink-900">{{ $wedding->quiz_mode === $mode ? '● ' : '' }}{{ $mode->label() }}</span>
                    <span class="mt-1 block text-sm text-ink-500">{{ $mode->description() }}</span>
                </button>
            @endforeach
        </div>
        @if ($wedding->quiz_mode === \App\Enums\QuizMode::Invitation)
            <a href="{{ route('couple.quiz.results') }}" class="mt-4 inline-block text-sm font-semibold text-gold-700 hover:underline">Voir qui connaît le mieux les mariés →</a>
        @endif
    </form>

    @if ($wedding->quiz_enabled && $wedding->quiz_mode === \App\Enums\QuizMode::JourJ)
        {{-- L'écran de la salle, à confier à l'animateur. --}}
        <section class="pattern-lattice relative mb-6 overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-8 text-ivory-50 shadow-lift sm:px-10" x-data="{ copied: false }">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-gold-500/15 blur-3xl"></div>
            <div class="relative grid gap-8 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-gold-300">Le jour J · Partie {{ mb_strtolower($phaseLabel) }}</p>
                    <h2 class="mt-2 font-serif text-3xl">L'écran de la salle</h2>
                    <ol class="mt-4 space-y-2 text-sm text-ivory-200/85">
                        <li><span class="font-semibold text-gold-200">1.</span> Branchez un ordinateur sur le projecteur ou l'écran de la salle.</li>
                        <li><span class="font-semibold text-gold-200">2.</span> Ouvrez le lien ci-dessous et passez en plein écran.</li>
                        <li><span class="font-semibold text-gold-200">3.</span> L'animateur lance la partie avec « Suivant » (ou la barre d'espace). Les invités jouent depuis leur invitation.</li>
                    </ol>
                </div>
                <div class="flex flex-col gap-3 lg:col-span-2 lg:justify-center">
                    <a href="{{ $wedding->quiz_screen_url }}" target="_blank" class="rounded-full bg-gradient-to-b from-gold-300 to-gold-500 px-6 py-3 text-center text-sm font-semibold text-ink-900 shadow-soft">Ouvrir l'écran du jeu</a>
                    <button type="button" class="rounded-full border border-white/20 px-6 py-3 text-sm font-semibold hover:bg-white/10"
                            x-on:click="navigator.clipboard.writeText(@js($wedding->quiz_screen_url)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span x-show="!copied">Copier le lien pour l'animateur</span>
                        <span x-show="copied" x-cloak>Lien copié ✓</span>
                    </button>
                    @if ($hasAnswers || $wedding->quiz_phase !== QuizPhase::Accueil)
                        <form method="POST" action="{{ route('couple.quiz.reset') }}" x-data="{ sure: false }" class="text-center text-xs">
                            @csrf
                            <button type="button" x-show="!sure" x-on:click="sure = true" class="text-ivory-200/70 underline-offset-4 hover:underline">Remettre la partie à zéro</button>
                            <span x-show="sure" x-cloak class="inline-flex gap-3">
                                <button class="font-semibold text-gold-200">Effacer les réponses et recommencer</button>
                                <button type="button" x-on:click="sure = false" class="text-ivory-200/70">Annuler</button>
                            </span>
                        </form>
                    @endif
                </div>
            </div>
            <p class="relative mt-6 text-xs text-ivory-200/60">Ce lien fait avancer la partie : ne le donnez qu'à l'animateur. Astuce : faites un essai avant le jour J, puis remettez la partie à zéro.</p>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Les questions, dans l'ordre du jeu. --}}
        <section class="space-y-4 lg:col-span-3">
            <div class="flex items-baseline justify-between">
                <h2 class="font-serif text-3xl text-ink-900">Vos questions</h2>
                <span class="text-sm text-ink-500">{{ $questions->count() }} / {{ $maxQuestions }}</span>
            </div>

            @forelse ($questions as $question)
                <article class="card p-5" x-data="{ editing: false, sure: false }">
                    <div x-show="!editing" class="flex gap-4">
                        <span class="font-serif text-2xl text-gold-600">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink-900">{{ $question->question }}</p>
                            <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                                @foreach ($question->choices as $i => $choice)
                                    <li @class([
                                        'rounded-full px-3 py-1',
                                        'bg-sage-50 font-semibold text-sage-700' => $i === $question->correct_choice,
                                        'bg-ivory-100 text-ink-600' => $i !== $question->correct_choice,
                                    ])>{{ ['A', 'B', 'C', 'D'][$i] }} · {{ $choice }}@if ($i === $question->correct_choice) ✓@endif</li>
                                @endforeach
                            </ul>
                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs">
                                <button type="button" x-on:click="editing = true" class="font-semibold text-ink-600 hover:text-ink-900">Modifier</button>
                                @unless ($loop->first)
                                    <form method="POST" action="{{ route('couple.quiz.move', $question) }}">@csrf @method('PATCH')<input type="hidden" name="direction" value="up"><button class="font-semibold text-ink-600 hover:text-ink-900">↑ Monter</button></form>
                                @endunless
                                @unless ($loop->last)
                                    <form method="POST" action="{{ route('couple.quiz.move', $question) }}">@csrf @method('PATCH')<input type="hidden" name="direction" value="down"><button class="font-semibold text-ink-600 hover:text-ink-900">↓ Descendre</button></form>
                                @endunless
                                <button type="button" x-show="!sure" x-on:click="sure = true" class="font-semibold text-clay-700">Supprimer</button>
                                <form method="POST" action="{{ route('couple.quiz.destroy', $question) }}" class="flex gap-3" x-show="sure" x-cloak>
                                    @csrf @method('DELETE')
                                    <button class="font-semibold text-clay-700">Confirmer</button>
                                    <button type="button" x-on:click="sure = false" class="text-ink-500">Annuler</button>
                                </form>
                                @if ($question->answers_count)
                                    <span class="ml-auto text-ink-400">{{ $question->answers_count }} réponse(s)</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div x-show="editing" x-cloak>
                        @include('couple.partials.quiz-form', ['action' => route('couple.quiz.update', $question), 'method' => 'PUT', 'question' => $question])
                        <button type="button" x-on:click="editing = false" class="mt-3 text-sm text-ink-500">Annuler</button>
                    </div>
                </article>
            @empty
                <div class="card px-6 py-12 text-center">
                    <p class="font-serif text-2xl text-ink-900">Aucune question pour l'instant</p>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-500">Comptez 8 à 12 questions pour un quart d'heure de jeu. Piochez dans les idées à droite pour aller plus vite.</p>
                </div>
            @endforelse
        </section>

        <aside class="space-y-6 lg:col-span-2">
            {{-- Ajouter une question, avec des idées toutes prêtes. --}}
            <section class="card p-6" x-data="quizSuggestions()">
                <p class="eyebrow">Nouvelle question</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($suggestions as [$text, $choices])
                        <button type="button" x-on:click="fill(@js($text), @js($choices))"
                                class="rounded-full border border-ivory-200 bg-ivory-50 px-3 py-1.5 text-left text-xs text-ink-600 hover:border-gold-400 hover:text-ink-900">{{ $text }}</button>
                    @endforeach
                </div>
                <div class="mt-5" x-ref="form">
                    @include('couple.partials.quiz-form', ['action' => route('couple.quiz.store'), 'method' => 'POST', 'question' => null, 'useOld' => true])
                </div>
            </section>

            {{-- Classement de la partie (après un essai ou le jour J). --}}
            @if ($leaderboard['players'])
                <section class="card p-6">
                    <p class="eyebrow">Classement</p>
                    <ol class="mt-4 space-y-2">
                        @foreach ($leaderboard['players'] as $player)
                            <li class="flex items-center justify-between gap-3 rounded-xl bg-ivory-100/70 px-4 py-2.5 text-sm">
                                <span class="min-w-0 truncate"><span class="mr-2 font-serif text-gold-600">{{ $loop->iteration }}</span><span class="font-semibold text-ink-900">{{ $player['name'] }}</span>@if ($player['table'])<span class="text-ink-500"> · {{ $player['table'] }}</span>@endif</span>
                                <span class="shrink-0 font-semibold text-ink-900">{{ number_format($player['points'], 0, ',', ' ') }} pts</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($leaderboard['tables'])
                        <p class="mt-5 text-sm text-ink-500">Meilleure table : <strong class="text-ink-900">{{ $leaderboard['tables'][0]['name'] }}</strong> ({{ number_format($leaderboard['tables'][0]['points'], 0, ',', ' ') }} pts de moyenne)</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>

    <script>
        window.quizSuggestions = () => ({
            fill(text, choices) {
                const form = this.$refs.form;
                form.querySelector('[name="question"]').value = text;
                for (let i = 0; i < 4; i++) {
                    form.querySelector(`[name="choices[${i}]"]`).value = choices[i] ?? '';
                }
                form.querySelector('[name="question"]').focus();
            },
        });
    </script>
</x-app-layout>
