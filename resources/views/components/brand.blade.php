{{-- Logo complet : monogramme doré + nom « OuiDay ». --}}
@props(['dark' => false])

<span translate="no" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 notranslate']) }}>
    <x-application-logo class="h-8 w-auto {{ $dark ? 'text-gold-300' : 'text-gold-500' }}" />
    <span class="font-serif text-[1.65rem] leading-none tracking-tight {{ $dark ? 'text-ivory-50' : 'text-ink-900' }}">
        <span class="italic font-semibold">Oui</span><span class="font-medium">Day</span>
    </span>
</span>
