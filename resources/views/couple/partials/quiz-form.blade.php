{{--
    Formulaire d'une question du jeu (ajout ou modification) : la question,
    jusqu'à 4 réponses et la bonne réponse cochée.
    Paramètres : $action, $method (POST / PUT), $question (facultatif), $useOld.
--}}
@php
    $question ??= null;
    $useOld ??= false;
    $value = fn (string $key, mixed $default) => $useOld ? old($key, $default) : $default;
    $choices = $value('choices', $question?->choices ?? []);
    $correct = (int) $value('correct_choice', $question?->correct_choice ?? 0);
    $letters = ['A', 'B', 'C', 'D'];
    $tones = ['bg-[#A8803A]', 'bg-[#4F6F5E]', 'bg-[#9A4E37]', 'bg-[#34405A]'];
@endphp
<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label value="La question" />
        <input type="text" name="question" maxlength="200" required value="{{ $value('question', $question?->question) }}"
               placeholder="Où se sont-ils rencontrés ?"
               class="mt-1 block w-full rounded-xl border-ivory-300 focus:border-gold-400 focus:ring-gold-100">
    </div>

    <fieldset>
        <legend class="text-sm font-medium text-ink-700">Les réponses proposées <span class="font-normal text-ink-400">(de 2 à 4, cochez la bonne)</span></legend>
        <div class="mt-2 grid gap-2 sm:grid-cols-2">
            @foreach ($letters as $i => $letter)
                <label class="flex items-center gap-3 rounded-xl border border-ivory-200 bg-white p-2 pr-3 focus-within:border-gold-400">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $tones[$i] }} font-serif text-sm text-white">{{ $letter }}</span>
                    <input type="text" name="choices[{{ $i }}]" maxlength="80" value="{{ $choices[$i] ?? '' }}"
                           placeholder="{{ $i < 2 ? 'Réponse '.$letter : 'Facultative' }}"
                           class="min-w-0 flex-1 border-0 p-1 text-sm focus:ring-0">
                    <input type="radio" name="correct_choice" value="{{ $i }}" @checked($correct === $i) title="Bonne réponse"
                           class="h-5 w-5 shrink-0 border-ivory-300 text-sage-500 focus:ring-sage-500">
                </label>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-ink-400">Le rond coché indique la bonne réponse.</p>
    </fieldset>

    <x-primary-button>{{ $question ? 'Enregistrer' : 'Ajouter la question' }}</x-primary-button>
</form>
