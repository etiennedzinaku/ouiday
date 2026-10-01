<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-full border border-ivory-300 bg-white px-6 py-3 text-sm font-semibold text-ink-800 transition duration-200 hover:border-gold-400 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 focus-visible:ring-offset-2 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
