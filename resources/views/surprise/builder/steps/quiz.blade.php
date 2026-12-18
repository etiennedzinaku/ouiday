{{-- Quiz « Tu te souviens ? » : 3 questions, la bonne réponse et deux fausses. --}}
<div class="space-y-6">
    <p class="text-sm text-ivory-200/60">Les réponses seront mélangées. Les bonnes réponses ouvrent le cadeau.</p>
    <template x-for="(item, i) in form.quiz.questions" :key="i">
        <fieldset class="rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04] p-5">
            <legend class="px-2 text-xs font-semibold uppercase tracking-[0.2em] text-gold-300" x-text="`Question ${i + 1}`"></legend>
            <input type="text" x-model="item.question" maxlength="120" :placeholder="['Où s\'est-on rencontrés ?', 'Mon plat préféré ?', 'Notre plus beau voyage ?'][i]" class="{{ $input }} text-base" :aria-label="`Question ${i + 1}`">
            <div class="mt-3 grid gap-2">
                <label class="flex items-center gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sage-500 text-ivory-50">@include('surprise.partials.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5'])</span>
                    <input type="text" x-model="item.answers[0]" maxlength="60" placeholder="La bonne réponse" class="{{ $input }} py-3 text-base">
                </label>
                <template x-for="j in [1, 2]" :key="j">
                    <label class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-ivory-50/20 text-xs text-ivory-200/50">×</span>
                        <input type="text" x-model="item.answers[j]" maxlength="60" placeholder="Une fausse réponse" class="{{ $input }} py-3 text-base">
                    </label>
                </template>
            </div>
        </fieldset>
    </template>
</div>
