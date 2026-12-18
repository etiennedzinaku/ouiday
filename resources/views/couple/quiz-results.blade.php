{{-- Résultats du quiz de l'invitation : qui connaît le mieux les mariés (vu par eux seuls). --}}
<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
            <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Qui vous connaît <span class="italic text-gold-600">le mieux ?</span></h1>
            <p class="mt-2 max-w-2xl text-ink-500">Les réponses de vos invités au quiz de l'invitation. Eux ne voient ni les bonnes réponses ni leur score : vous seuls connaissez la vérité.</p>
        </div>
    </x-slot>

    @if ($results['players']->isEmpty())
        <div class="card px-6 py-16 text-center">
            <p class="font-serif text-3xl text-ink-900">Personne n'a encore joué</p>
            <p class="mx-auto mt-2 max-w-md text-ink-500">Le quiz est en bas de chaque invitation. Dès qu'un invité répond, son score apparaît ici.</p>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Classement des invités. --}}
            <section class="card p-6 lg:col-span-2">
                <div class="flex items-baseline justify-between">
                    <p class="eyebrow">Classement</p>
                    <span class="text-sm text-ink-500">{{ $results['players']->count() }} participant(s)</span>
                </div>
                <ol class="mt-4 space-y-2">
                    @foreach ($results['players'] as $player)
                        <li class="flex items-center justify-between gap-3 rounded-xl bg-ivory-100/70 px-4 py-2.5 text-sm">
                            <span class="min-w-0 truncate"><span class="mr-2 font-serif text-gold-600">{{ $loop->iteration }}</span><span class="font-semibold text-ink-900">{{ $player['name'] }}</span>@if ($player['table'])<span class="text-ink-500"> · {{ $player['table'] }}</span>@endif</span>
                            <span @class(['shrink-0 font-semibold', 'text-sage-700' => $player['score'] === $results['total'], 'text-ink-900' => $player['score'] !== $results['total']])>{{ $player['score'] }} / {{ $results['total'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Ce qu'ont répondu les invités, question par question. --}}
            <section class="space-y-4 lg:col-span-3">
                @foreach ($results['questions'] as $question)
                    <article class="card p-5">
                        <p class="font-semibold text-ink-900"><span class="mr-2 font-serif text-2xl text-gold-600">{{ $loop->iteration }}</span>{{ $question['question'] }}</p>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($question['choices'] as $index => $choice)
                                @php($share = $question['answers'] ? round($choice['count'] / $question['answers'] * 100) : 0)
                                <li>
                                    <div class="flex justify-between gap-3">
                                        <span @class(['font-semibold text-sage-700' => $index === $question['correct'], 'text-ink-600' => $index !== $question['correct']])>{{ ['A', 'B', 'C', 'D'][$index] }} · {{ $choice['label'] }}@if ($index === $question['correct']) ✓@endif</span>
                                        <span class="shrink-0 text-ink-500">{{ $choice['count'] }} · {{ $share }} %</span>
                                    </div>
                                    <div class="mt-1 h-2 overflow-hidden rounded-full bg-ivory-100">
                                        <div @class(['h-full rounded-full', 'bg-sage-500' => $index === $question['correct'], 'bg-gold-300' => $index !== $question['correct']]) style="width: {{ $share }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </section>
        </div>
    @endif
</x-app-layout>
