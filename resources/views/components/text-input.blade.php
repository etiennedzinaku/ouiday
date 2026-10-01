@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-ivory-300 bg-white px-4 py-3 text-ink-900 placeholder:text-ink-400 shadow-sm transition focus:border-gold-400 focus:ring-4 focus:ring-gold-100 disabled:bg-ivory-100']) }}>
