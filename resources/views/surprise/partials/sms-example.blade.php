{{-- Exemple de SMS de confirmation : où trouver l'ID de transaction (illustration, sans marque). --}}
<div class="rounded-3xl border border-ivory-50/10 bg-[#0B0F26] p-4">
    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-ivory-200/50">Exemple de SMS reçu</p>
    <div class="mt-3 max-w-[18rem] rounded-2xl rounded-tl-sm bg-ivory-50/10 px-4 py-3 text-[0.8rem] leading-relaxed text-ivory-100">
        Transfert de 250 F vers 79 72 14 82 réussi le 18/12 à 20:14.
        <span class="mt-1 block">Frais : 0 F. Nouveau solde : 4 750 F.</span>
        <span class="mt-1 block">
            <span class="rounded bg-gold-300/25 px-1 font-semibold text-gold-100 ring-1 ring-gold-300">ID : CI261218.2014.A47309</span>
        </span>
    </div>
    <p class="mt-3 flex items-start gap-2 text-xs text-ivory-200/60">
        @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'mt-0.5 h-3.5 w-3.5 shrink-0 rotate-90 text-gold-200'])
        L'ID (ou « Ref », « Txn ID ») est la suite de lettres et de chiffres à recopier. Le texte exact dépend de ton réseau.
    </p>
</div>
