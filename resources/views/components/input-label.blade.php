@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold uppercase tracking-[0.14em] text-ink-500']) }}>
    {{ $value ?? $slot }}
</label>
