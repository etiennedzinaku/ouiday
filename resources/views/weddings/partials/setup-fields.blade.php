{{-- Informations de départ d'un mariage (création par l'admin, un organisateur ou l'inscription). --}}
<div class="grid gap-6 sm:grid-cols-2">
    <div>
        <x-input-label for="groom_name" value="Prénom du marié" />
        <x-text-input id="groom_name" name="groom_name" class="mt-2 block w-full" :value="old('groom_name')" required placeholder="Kossi" />
        <x-input-error :messages="$errors->get('groom_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="bride_name" value="Prénom de la mariée" />
        <x-text-input id="bride_name" name="bride_name" class="mt-2 block w-full" :value="old('bride_name')" required placeholder="Ella" />
        <x-input-error :messages="$errors->get('bride_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="groom_family" value="Famille du marié (facultatif)" />
        <x-text-input id="groom_family" name="groom_family" class="mt-2 block w-full" :value="old('groom_family')" placeholder="Amouzou" />
    </div>
    <div>
        <x-input-label for="bride_family" value="Famille de la mariée (facultatif)" />
        <x-text-input id="bride_family" name="bride_family" class="mt-2 block w-full" :value="old('bride_family')" placeholder="Lawson" />
    </div>
    <div>
        <x-input-label for="wedding_date" value="Date du mariage" />
        <x-text-input id="wedding_date" name="wedding_date" type="date" class="mt-2 block w-full" :value="old('wedding_date')" required />
        <x-input-error :messages="$errors->get('wedding_date')" class="mt-2" />
    </div>
</div>

<div>
    <x-input-label value="Thème" />
    @include('weddings.partials.theme-picker', ['selected' => old('theme', 'royal_kente')])
    <x-input-error :messages="$errors->get('theme')" class="mt-2" />
</div>
