@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-sage-50 px-4 py-3 text-sm font-medium text-sage-700']) }}>
        {{ $status }}
    </div>
@endif
