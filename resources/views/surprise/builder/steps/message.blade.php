{{-- Message tapé, ou écrit au doigt (rejoué trait par trait sur la carte). --}}
<div>
    <div class="inline-flex rounded-full border border-ivory-50/10 p-1 text-sm">
        <button type="button" @click="form.message.mode = 'typed'" :class="form.message.mode === 'typed' ? 'bg-ivory-50 text-ink-900' : 'text-ivory-200/70'" class="rounded-full px-5 py-2 font-semibold transition">Je tape</button>
        <button type="button" @click="form.message.mode = 'drawn'" :class="form.message.mode === 'drawn' ? 'bg-ivory-50 text-ink-900' : 'text-ivory-200/70'" class="flex items-center gap-2 rounded-full px-5 py-2 font-semibold transition">
            @include('surprise.partials.icon', ['name' => 'pen', 'class' => 'h-4 w-4'])
            J'écris au doigt
        </button>
    </div>

    <div x-show="form.message.mode === 'typed'" class="mt-5">
        <label for="message-text" class="sr-only">Ton message</label>
        <textarea id="message-text" x-model="form.message.text" rows="6" maxlength="{{ \App\Support\Surprise\Steps\MessageStep::MAX_TEXT }}" placeholder="Écris ce que tu as sur le cœur…" class="{{ $input }} resize-none font-serif text-2xl leading-snug"></textarea>
        <p class="mt-2 text-right text-xs text-ivory-200/40" x-text="`${(form.message.text || '').length} / {{ \App\Support\Surprise\Steps\MessageStep::MAX_TEXT }}`"></p>
    </div>

    <template x-if="form.message.mode === 'drawn'">
        <div x-data="drawingPad" class="mt-5">
            <canvas x-ref="canvas" @pointerdown="start($event)" @pointermove="move($event)" @pointerup="end()" @pointercancel="end()" @pointerleave="end()"
                    class="sky-pad h-72 w-full rounded-3xl border border-ivory-50/15 bg-ivory-50/[0.03]" aria-label="Zone pour écrire au doigt"></canvas>
            <div class="mt-3 flex items-center justify-between text-sm">
                <p class="text-ivory-200/60" x-text="full ? 'La zone est pleine : c\'est parfait comme ça.' : 'Ton écriture sera rejouée trait par trait.'"></p>
                <div class="flex gap-4">
                    <button type="button" @click="undo()" class="font-semibold text-gold-200">Annuler</button>
                    <button type="button" @click="clear()" class="font-semibold text-ivory-200/70">Effacer</button>
                </div>
            </div>
        </div>
    </template>
</div>
