{{-- Une notification (menu de la cloche, ou page complète). --}}
@php
    $data = $notification->data;
    $kind = $data['kind'] ?? 'info';
    $icon = [
        'confirme' => ['🎉', 'bg-sage-50'],
        'decline' => ['✉️', 'bg-ivory-100'],
        'cadeau' => ['💝', 'bg-gold-100'],
        'benediction' => ['🎙️', 'bg-gold-100'],
        'alerte' => ['⚠️', 'bg-amber-50'],
    ][$kind] ?? ['🔔', 'bg-ivory-100'];
    $isNew = isset($unreadIds) ? in_array($notification->id, $unreadIds, true) : $notification->read_at === null;
    $compact ??= false;
@endphp

<div @class(['flex gap-3 rounded-xl', 'px-3 py-2.5' => $compact, 'p-4' => ! $compact, 'bg-gold-100/40' => $isNew])>
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $icon[1] }} text-base" aria-hidden="true">{{ $icon[0] }}</span>
    <div class="min-w-0 flex-1">
        <p @class(['text-sm text-ink-900', 'font-semibold' => $isNew, 'line-clamp-2' => $compact])>{{ $data['title'] ?? '' }}</p>
        @if (! empty($data['body']))
            <p @class(['mt-0.5 text-sm italic text-ink-500', 'line-clamp-1' => $compact])>« {{ $data['body'] }} »</p>
        @endif
        <p class="mt-1 text-xs text-ink-400">{{ $notification->created_at->diffForHumans() }}</p>
    </div>
</div>
