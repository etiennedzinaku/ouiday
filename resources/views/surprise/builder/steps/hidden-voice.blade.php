{{-- Vocal caché, joué à la fin de la carte. --}}
<div x-data="voiceRecorder">
    <template x-if="!supported">
        <p class="rounded-2xl border border-ivory-50/10 bg-ivory-50/5 px-5 py-4 text-sm text-ivory-200/80">
            Ce navigateur ne permet pas d'enregistrer. Ouvre ce lien dans Chrome pour ajouter ta voix, ou passe cette étape.
        </p>
    </template>

    <template x-if="supported">
        <div class="flex flex-col items-center text-center">
            <button type="button" @click="toggle()" :disabled="uploading" :aria-pressed="recording"
                    :class="recording ? 'bg-clay-500 text-ivory-50 shadow-clay-500/40 animate-pulse' : 'bg-gradient-to-br from-gold-200 to-gold-500 text-ink-900 shadow-gold-500/30'"
                    class="flex h-28 w-28 items-center justify-center rounded-full shadow-2xl transition disabled:opacity-50"
                    :aria-label="recording ? 'Arrêter l\'enregistrement' : 'Enregistrer'">
                @include('surprise.partials.icon', ['name' => 'mic', 'class' => 'h-11 w-11'])
            </button>
            <p class="mt-4 font-serif text-3xl tabular-nums lining-nums" x-text="clock(seconds)"></p>
            <p class="mt-1 text-sm text-ivory-200/60" x-text="uploading ? 'Envoi…' : (recording ? 'Touche pour arrêter' : (voice() ? 'Touche pour en enregistrer un autre' : 'Touche pour parler · une minute au plus'))"></p>

            <template x-if="voice() && !recording">
                <div class="mt-6 flex w-full items-center gap-3 rounded-2xl border border-ivory-50/10 bg-ivory-50/5 p-3">
                    <audio :src="voice().url" controls preload="none" class="h-10 flex-1"></audio>
                    <button type="button" @click="remove(voice())" class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-200/70 hover:text-clay-500" aria-label="Supprimer le vocal">
                        @include('surprise.partials.icon', ['name' => 'trash', 'class' => 'h-5 w-5'])
                    </button>
                </div>
            </template>
        </div>
    </template>
    <p x-show="problem" x-cloak x-text="problem" class="mt-4 text-center text-sm text-clay-500"></p>
</div>
