{{-- Photos : chacune deviendra un ballon à éclater. Réduites dans le téléphone avant l'envoi. --}}
<div x-data="photoPicker">
    <div class="grid grid-cols-3 gap-3">
        <template x-for="photo in photos()" :key="photo.id">
            <div class="group relative aspect-square overflow-hidden rounded-2xl bg-ivory-50/5">
                <img :src="photo.url" alt="" class="h-full w-full object-cover" loading="lazy">
                <button type="button" @click="remove(photo)" class="absolute right-1.5 top-1.5 flex h-8 w-8 items-center justify-center rounded-full bg-black/60 text-ivory-50" aria-label="Retirer cette photo">
                    @include('surprise.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                </button>
            </div>
        </template>
        <template x-for="n in uploading" :key="'up' + n">
            <div class="flex aspect-square items-center justify-center rounded-2xl border border-ivory-50/10 bg-ivory-50/5">
                <span class="h-6 w-6 animate-spin rounded-full border-2 border-gold-200 border-t-transparent"></span>
            </div>
        </template>
        <label x-show="remaining > 0" class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-gold-300/40 text-gold-200 transition hover:bg-ivory-50/5">
            @include('surprise.partials.icon', ['name' => 'camera', 'class' => 'h-7 w-7'])
            <span class="text-xs font-semibold">Ajouter</span>
            <input type="file" accept="image/*" multiple class="sr-only" @change="pick($event)">
        </label>
    </div>
    <p class="mt-4 flex items-start gap-2 text-sm text-ivory-200/60">
        @include('surprise.partials.icon', ['name' => 'balloon', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-gold-200'])
        Jusqu'à {{ \App\Support\Surprise\Steps\BalloonsStep::MAX_PHOTOS }} photos. Chacune deviendra un ballon à éclater.
    </p>
    <p x-show="problem" x-cloak x-text="problem" class="mt-3 text-sm text-clay-500"></p>
</div>
