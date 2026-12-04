{{-- Champs d'un événement (ajout ou modification). --}}
@php
    $value = fn (string $field, $default = null) => $event ? old($field, $event->$field) : old($field, $default);
    $type = $event ? old('type', $event->type->value) : old('type', 'reception');
    $startsAt = $event ? old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) : old('starts_at');
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label value="Type" />
        <select name="type" class="mt-2 block w-full rounded-xl border-ivory-300 focus:border-gold-400 focus:ring-gold-100">
            @foreach (\App\Enums\EventType::cases() as $case)
                <option value="{{ $case->value }}" @selected($type === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label value="Titre affiché" />
        <x-text-input name="title" class="mt-2 block w-full" :value="$value('title')" required placeholder="Cérémonie de la dot" />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>
    <div>
        <x-input-label value="Date et heure" />
        <x-text-input name="starts_at" type="datetime-local" class="mt-2 block w-full" :value="$startsAt" required />
        <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label value="Lieu" />
        <x-text-input name="venue_name" class="mt-2 block w-full" :value="$value('venue_name')" required placeholder="Hôtel 2 Février" />
        <x-input-error :messages="$errors->get('venue_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label value="Adresse" />
        <x-text-input name="address" class="mt-2 block w-full" :value="$value('address')" placeholder="Place de l'Indépendance, Lomé" />
    </div>
    <div>
        <x-input-label value="Tenue (facultatif)" />
        <x-text-input name="dress_code" class="mt-2 block w-full" :value="$value('dress_code')" placeholder="Tenue traditionnelle" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label value="Lien Google Maps (facultatif)" />
        <x-text-input name="google_maps_url" type="url" class="mt-2 block w-full" :value="$value('google_maps_url')" placeholder="https://maps.app.goo.gl/…" />
        <p class="mt-1.5 text-xs text-ink-400">Sans lien, le bouton « Itinéraire » cherche le lieu et l'adresse dans Google Maps.</p>
        <x-input-error :messages="$errors->get('google_maps_url')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label value="Lien pour suivre en ligne : Zoom, YouTube… (facultatif)" />
        <x-text-input name="stream_url" type="url" class="mt-2 block w-full" :value="$value('stream_url')" placeholder="https://zoom.us/j/…" />
        <p class="mt-1.5 text-xs text-ink-400">Les invités voient un bouton « Suivre en direct » sur ce moment du programme. Vous pouvez l'ajouter jusqu'au jour J.</p>
        <x-input-error :messages="$errors->get('stream_url')" class="mt-2" />
        <label class="mt-3 flex items-start gap-3 text-sm text-ink-600">
            <input type="checkbox" name="stream_planned" value="1" @checked($value('stream_planned')) class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
            <span>Retransmission prévue, lien ajouté plus tard : le bouton « Suivre en direct » s'affiche déjà et indique aux invités que le lien arrivera le jour J.</span>
        </label>
    </div>
</div>
