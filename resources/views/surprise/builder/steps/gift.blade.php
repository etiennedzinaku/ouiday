{{-- Cadeau : un ticket « Bon pour : ... » libéré par la boîte à secouer. --}}
<div>
    <div class="rounded-3xl border border-dashed border-gold-300/40 bg-gradient-to-br from-gold-300/10 to-transparent p-6">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Bon pour</p>
        <label for="gift-title" class="sr-only">Ce que tu offres</label>
        <input id="gift-title" type="text" x-model="form.gift.title" maxlength="80" placeholder="une soirée ciné samedi 20h"
               class="mt-2 w-full border-0 border-b border-ivory-50/20 bg-transparent px-0 py-2 font-serif text-3xl text-ivory-50 placeholder:text-ivory-200/30 focus:border-gold-300 focus:ring-0">
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach (['une soirée ciné samedi 20h', 'un resto rien que nous deux', 'une journée à la plage', 'un massage', 'un week-end surprise'] as $idea)
            <button type="button" @click="form.gift.title = @js($idea)" class="rounded-full border border-ivory-50/10 px-4 py-2 text-sm text-ivory-200/80 transition hover:border-gold-300/50 hover:text-ivory-50">{{ $idea }}</button>
        @endforeach
    </div>
    <p class="mt-5 flex items-start gap-2 text-sm text-ivory-200/60">
        @include('surprise.partials.icon', ['name' => 'gift', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-gold-200'])
        Il secouera une boîte pour libérer ce ticket, puis touchera « J'accepte ». Sans cadeau, des confettis.
    </p>
</div>
