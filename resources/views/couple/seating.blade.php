{{--
    Plan de tables : la salle vue de haut. On déplace les tables du doigt ou
    à la souris ; on touche une table, puis « Placer » à côté d'un invité.
--}}
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Plan de <span class="italic text-gold-600">tables</span></h1>
        <p class="mt-2 max-w-2xl text-ink-500">Déplacez les tables comme dans votre salle. Touchez une table, puis placez-y vos invités. Chaque invité verra sa table sur son invitation, et l'accueil la lui annoncera à l'entrée.</p>
    </x-slot>

    <div x-data="seatingPlan(@js($tables), @js($guests), @js(route('couple.seating.store')))" class="grid gap-6 xl:grid-cols-[1fr_24rem]">
        {{-- La salle. --}}
        <section class="card overflow-hidden p-3 sm:p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3 px-1">
                <p class="text-sm text-ink-500"><span class="font-semibold text-ink-900" x-text="tables.length"></span> table(s) · <span class="font-semibold text-ink-900" x-text="seatedCount"></span> invité(s) placé(s) sur <span x-text="guests.filter(g => g.status !== 'decline').length"></span></p>
                <p class="text-xs text-ink-400">Glissez une table pour la déplacer</p>
            </div>
            <div class="relative aspect-[4/3] w-full touch-none select-none overflow-hidden rounded-2xl border border-ivory-200 bg-ivory-100/60 [background-image:radial-gradient(#E2D3B8_1px,transparent_1px)] [background-size:22px_22px]" x-ref="room">
                {{-- Repère : l'estrade des mariés. --}}
                <div class="pointer-events-none absolute left-1/2 top-3 -translate-x-1/2 rounded-full bg-ink-900 px-5 py-1.5 text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-gold-300">Estrade des mariés</div>

                <template x-for="table in tables" :key="table.id">
                    <button type="button"
                            class="absolute flex -translate-x-1/2 -translate-y-1/2 flex-col items-center justify-center text-center shadow-soft transition-[box-shadow,transform] focus:outline-none"
                            :class="[
                                table.shape === 'long' ? 'h-12 w-28 rounded-xl sm:h-14 sm:w-36' : 'h-16 w-16 rounded-full sm:h-20 sm:w-20',
                                selectedId === table.id ? 'z-10 scale-110 bg-ink-900 text-ivory-50 ring-4 ring-gold-400/60' : 'bg-white text-ink-900 ring-1 ring-ivory-300 hover:ring-gold-400',
                                seats(table) > table.capacity ? '!ring-2 !ring-clay-500' : '',
                            ]"
                            :style="`left: ${table.x / 10}%; top: ${table.y / 10}%`"
                            x-on:pointerdown="startDrag($event, table)"
                            :aria-label="`Table ${table.name}, ${seats(table)} places occupées sur ${table.capacity}`">
                        <span class="max-w-full truncate px-1 text-[0.7rem] font-semibold leading-tight sm:text-xs" x-text="table.name"></span>
                        <span class="text-[0.65rem] opacity-70" x-text="`${seats(table)}/${table.capacity}`"></span>
                    </button>
                </template>

                <p x-show="!tables.length" class="absolute inset-0 flex items-center justify-center p-6 text-center text-sm text-ink-500">Ajoutez votre première table à droite.</p>
            </div>
        </section>

        <aside class="space-y-6">
            {{-- Table sélectionnée. --}}
            <section class="card p-5" x-show="selected" x-cloak>
                <template x-if="selected">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="eyebrow">Table sélectionnée</p>
                                <h2 class="mt-1 font-serif text-3xl text-ink-900" x-text="selected.name"></h2>
                                <p class="text-sm" :class="seats(selected) > selected.capacity ? 'text-clay-700 font-semibold' : 'text-ink-500'" x-text="`${seats(selected)} place(s) occupée(s) sur ${selected.capacity}`"></p>
                            </div>
                            <button type="button" x-on:click="selectedId = null" class="rounded-full p-2 text-ink-400 hover:text-ink-900" aria-label="Fermer">✕</button>
                        </div>

                        <ul class="mt-4 space-y-2">
                            <template x-for="guest in guestsAt(selected)" :key="guest.id">
                                <li class="flex items-center justify-between gap-2 rounded-xl bg-ivory-100/70 px-3 py-2 text-sm">
                                    <span class="min-w-0 truncate"><span class="font-semibold text-ink-900" x-text="guest.name"></span> <span class="text-ink-400" x-text="guest.seats > 1 ? `· ${guest.seats} pers.` : ''"></span></span>
                                    <button type="button" x-on:click="assign(guest, null)" class="shrink-0 text-xs font-semibold text-clay-700 hover:underline">Retirer</button>
                                </li>
                            </template>
                            <li x-show="!guestsAt(selected).length" class="rounded-xl bg-ivory-100/70 px-3 py-3 text-sm text-ink-500">Personne pour l'instant : placez des invités depuis la liste ci-dessous.</li>
                        </ul>

                        <details class="mt-4 rounded-xl border border-ivory-200">
                            <summary class="cursor-pointer list-none px-4 py-3 text-sm font-semibold text-ink-800">Modifier la table</summary>
                            <form class="space-y-3 border-t border-ivory-200 p-4" x-on:submit.prevent="saveTable($event.target)">
                                <input name="name" :value="selected.name" required maxlength="60" class="w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Nom">
                                <div class="grid grid-cols-2 gap-2">
                                    <input name="capacity" type="number" min="1" max="60" :value="selected.capacity" class="rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Places">
                                    <select name="shape" class="rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Forme">
                                        @foreach (\App\Models\SeatingTable::SHAPES as $value => $label)
                                            <option value="{{ $value }}" :selected="selected.shape === @js($value)">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input name="location_hint" :value="selected.hint" maxlength="120" placeholder="Repère pour l'invité (ex : à gauche de l'estrade)" class="w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100">
                                <p class="text-xs text-clay-700" x-text="error" x-show="error"></p>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <button class="rounded-full bg-ink-900 px-4 py-2 text-sm font-semibold text-ivory-50">Enregistrer</button>
                                    <button type="button" x-on:click="removeTable(selected)" class="text-sm font-semibold text-clay-700 hover:underline">Supprimer la table</button>
                                </div>
                            </form>
                        </details>
                    </div>
                </template>
            </section>

            {{-- Ajouter une table. --}}
            <section class="card p-5">
                <p class="eyebrow">Nouvelle table</p>
                <form class="mt-3 space-y-3" x-on:submit.prevent="addTable($event.target)">
                    <input name="name" required maxlength="60" placeholder="Nom (ex : Baobab, Table 1)" class="w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Nom de la table">
                    <div class="grid grid-cols-2 gap-2">
                        <input name="capacity" type="number" min="1" max="60" value="10" class="rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Places">
                        <select name="shape" class="rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Forme">
                            @foreach (\App\Models\SeatingTable::SHAPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-xs text-clay-700" x-text="addError" x-show="addError"></p>
                    <button class="w-full rounded-full bg-ink-900 px-4 py-2.5 text-sm font-semibold text-ivory-50 hover:bg-ink-800">Ajouter la table</button>
                </form>
            </section>

            {{-- Invités. --}}
            <section class="card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="eyebrow">Invités</p>
                    <label class="flex items-center gap-2 text-xs text-ink-500"><input type="checkbox" x-model="onlyUnseated" class="rounded border-ivory-300 text-gold-500 focus:ring-gold-300"> Sans table</label>
                </div>
                <input type="search" x-model="search" placeholder="Rechercher…" class="mt-3 w-full rounded-full border-ivory-300 px-4 py-2 text-sm focus:border-gold-400 focus:ring-gold-100" aria-label="Rechercher un invité">
                <p class="mt-3 text-xs text-ink-400" x-show="!selected">Touchez d'abord une table sur le plan pour y placer des invités.</p>
                <ul class="mt-3 max-h-[28rem] space-y-1.5 overflow-y-auto pr-1">
                    <template x-for="guest in filteredGuests" :key="guest.id">
                        <li class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm" :class="guest.table ? 'bg-white ring-1 ring-ivory-200' : 'bg-ivory-100/70'">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink-900" x-text="guest.name"></span>
                                <span class="block truncate text-xs" :class="guest.status === 'confirme' ? 'text-sage-700' : 'text-ink-400'" x-text="[guest.status === 'confirme' ? 'Confirmé' : (guest.status === 'decline' ? 'Décliné' : 'En attente'), guest.seats > 1 ? guest.seats + ' pers.' : null, guest.table].filter(Boolean).join(' · ')"></span>
                            </span>
                            <button type="button" x-show="selected && guest.table !== selected?.name" x-on:click="assign(guest, selected)"
                                    class="shrink-0 rounded-full bg-ink-900 px-3 py-1.5 text-xs font-semibold text-ivory-50 hover:bg-ink-800">Placer</button>
                        </li>
                    </template>
                    <li x-show="!filteredGuests.length" class="px-3 py-4 text-center text-sm text-ink-500">Aucun invité.</li>
                </ul>
            </section>
        </aside>
    </div>

    <script>
        window.seatingPlan = (tables, guests, storeUrl) => ({
            tables,
            guests,
            selectedId: null,
            search: '',
            onlyUnseated: true,
            error: '',
            addError: '',
            drag: null,

            get selected() { return this.tables.find((t) => t.id === this.selectedId) || null; },
            get seatedCount() { return this.guests.filter((g) => g.table).length; },
            get filteredGuests() {
                const q = this.search.trim().toLowerCase();
                return this.guests.filter((g) => (!this.onlyUnseated || !g.table) && g.status !== 'decline'
                    && (!q || g.name.toLowerCase().includes(q) || g.fullName.toLowerCase().includes(q)));
            },
            guestsAt(table) { return this.guests.filter((g) => g.table === table.name); },
            seats(table) { return this.guestsAt(table).reduce((sum, g) => sum + g.seats, 0); },

            async request(url, method, body) {
                const response = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: body ? JSON.stringify(body) : undefined,
                });
                const json = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(json.message || 'Une erreur est survenue. Réessayez.');
                return json;
            },

            /* Glisser une table : position en millièmes de la salle. Un simple toucher la sélectionne. */
            startDrag(event, table) {
                const room = this.$refs.room.getBoundingClientRect();
                const origin = { x: table.x, y: table.y };
                let moved = false;
                event.target.setPointerCapture?.(event.pointerId);

                const move = (e) => {
                    const x = Math.round(Math.min(980, Math.max(20, (e.clientX - room.left) / room.width * 1000)));
                    const y = Math.round(Math.min(970, Math.max(30, (e.clientY - room.top) / room.height * 1000)));
                    if (Math.abs(x - origin.x) > 8 || Math.abs(y - origin.y) > 8) moved = true;
                    if (moved) { table.x = x; table.y = y; }
                };
                const up = async () => {
                    window.removeEventListener('pointermove', move);
                    window.removeEventListener('pointerup', up);
                    if (!moved) { this.selectedId = this.selectedId === table.id ? null : table.id; return; }
                    try { await this.request(table.moveUrl, 'PATCH', { pos_x: table.x, pos_y: table.y }); }
                    catch (e) { table.x = origin.x; table.y = origin.y; }
                };
                window.addEventListener('pointermove', move);
                window.addEventListener('pointerup', up);
            },

            async addTable(form) {
                this.addError = '';
                const data = Object.fromEntries(new FormData(form));
                try {
                    const { table } = await this.request(storeUrl, 'POST', data);
                    this.tables.push(table);
                    this.selectedId = table.id;
                    form.reset();
                } catch (e) { this.addError = e.message; }
            },

            async saveTable(form) {
                this.error = '';
                const table = this.selected;
                const oldName = table.name;
                try {
                    const { table: saved } = await this.request(table.updateUrl, 'PUT', Object.fromEntries(new FormData(form)));
                    Object.assign(table, saved);
                    this.guests.filter((g) => g.table === oldName).forEach((g) => { g.table = saved.name; });
                } catch (e) { this.error = e.message; }
            },

            async removeTable(table) {
                try {
                    await this.request(table.deleteUrl, 'DELETE');
                    this.guests.filter((g) => g.table === table.name).forEach((g) => { g.table = null; });
                    this.tables = this.tables.filter((t) => t.id !== table.id);
                    this.selectedId = null;
                } catch (e) { this.error = e.message; }
            },

            async assign(guest, table) {
                const previous = guest.table;
                guest.table = table ? table.name : null;
                try { await this.request(guest.assignUrl, 'PATCH', { table_id: table ? table.id : null }); }
                catch (e) { guest.table = previous; }
            },
        });
    </script>
</x-app-layout>
