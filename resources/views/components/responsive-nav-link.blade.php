@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-xl bg-ink-900 px-4 py-3 text-start text-base font-semibold text-ivory-50 transition'
            : 'block w-full rounded-xl px-4 py-3 text-start text-base font-medium text-ink-600 transition hover:bg-ivory-100 hover:text-ink-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
