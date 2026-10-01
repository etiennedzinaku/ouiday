@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center rounded-full bg-ink-900 px-4 py-2 text-sm font-semibold text-ivory-50 transition'
            : 'inline-flex items-center rounded-full px-4 py-2 text-sm font-medium text-ink-500 transition hover:bg-ivory-100 hover:text-ink-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
