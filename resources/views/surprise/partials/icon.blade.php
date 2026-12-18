{{--
    Icônes fines des cartes surprises (trait currentColor, jamais d'emoji).
    Usage : @include('surprise.partials.icon', ['name' => 'candle', 'class' => 'h-6 w-6'])
--}}
<svg class="{{ $class ?? 'h-6 w-6' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('candle')
            <path d="M12 3c1.2 1.4 1.6 2.4 1.6 3.2A1.6 1.6 0 0 1 12 7.8a1.6 1.6 0 0 1-1.6-1.6c0-.8.4-1.8 1.6-3.2Z"/><rect x="9.5" y="10" width="5" height="11" rx="1"/><path d="M12 7.8V10"/>
            @break
        @case('balloon')
            <path d="M12 3a5.5 5.5 0 0 0-5.5 5.6c0 3.4 2.9 6.6 5.5 7.4 2.6-.8 5.5-4 5.5-7.4A5.5 5.5 0 0 0 12 3Z"/><path d="m11 16 1 1.5 1-1.5"/><path d="M12 17.5c0 1.5-1.5 2-1.5 3.5"/>
            @break
        @case('pen')
            <path d="M4 20c2.5-.5 4-1.5 4-1.5L19 7.5a2.1 2.1 0 0 0-3-3L5 15.5S4 17 4 20Z"/><path d="m14.5 6 3 3"/>
            @break
        @case('mic')
            <rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0"/><path d="M12 17.5V21"/>
            @break
        @case('question')
            <circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8.9c0 1.6-2.4 2.1-2.4 3.6"/><path d="M12 17h.01"/>
            @break
        @case('gift')
            <rect x="3.5" y="8.5" width="17" height="4" rx="1"/><path d="M5 12.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-7.5"/><path d="M12 8.5V21"/><path d="M12 8.5S10.8 4 8.4 4a2.2 2.2 0 0 0 0 4.5H12Zm0 0s1.2-4.5 3.6-4.5a2.2 2.2 0 0 1 0 4.5H12Z"/>
            @break
        @case('lock')
            <rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/>
            @break
        @case('sparkle')
            <path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="m6.5 6.5 2 2M15.5 15.5l2 2M17.5 6.5l-2 2M8.5 15.5l-2 2"/>
            @break
        @case('star')
            <path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9Z"/>
            @break
        @case('phone')
            <rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18.5h2"/>
            @break
        @case('send')
            <path d="M21 3 10.5 13.5"/><path d="m21 3-6.5 18-4-7.5L3 9.5Z"/>
            @break
        @case('wallet')
            <rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M16 15h2"/><path d="M6 6V4.5A1.5 1.5 0 0 1 7.5 3H17"/>
            @break
        @case('globe')
            <circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3Z"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('camera')
            <path d="M4 8h3l1.5-2.5h7L17 8h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13.5" r="3.5"/>
            @break
        @case('firework')
            <path d="M12 12v9"/><path d="M12 12 7 5M12 12l5-7M12 12 4.5 10M12 12l7.5-2M12 12V3"/>
            @break
        @case('trash')
            <path d="M4 7h16"/><path d="M9.5 7V4.5h5V7"/><path d="M6 7l1 13h10l1-13"/>
            @break
        @case('check')
            <path d="m5 12.5 4.5 4.5L19 7.5"/>
            @break
        @case('arrow-left')
            <path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>
            @break
        @case('hourglass')
            <path d="M7 3h10M7 21h10"/><path d="M8 3v3.5a4 4 0 0 0 1.6 3.2L12 11.5l2.4-1.8A4 4 0 0 0 16 6.5V3"/><path d="M8 21v-3.5a4 4 0 0 1 1.6-3.2L12 12.5l2.4 1.8a4 4 0 0 1 1.6 3.2V21"/>
            @break
        @case('copy')
            <rect x="8.5" y="8.5" width="12" height="12" rx="2"/><path d="M15.5 8.5V5a1.5 1.5 0 0 0-1.5-1.5H5A1.5 1.5 0 0 0 3.5 5v9A1.5 1.5 0 0 0 5 15.5h3.5"/>
            @break
        @case('alert')
            <circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5"/><path d="M12 16.5h.01"/>
            @break
        @case('whatsapp')
            <path d="M4 20l1.2-3.6A8 8 0 1 1 8 19.1Z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-2-2l.8-1-1-2Z"/>
            @break
        @case('heart')
            <path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.4a4.3 4.3 0 0 1 7.5 2.4C19.5 15.4 12 20 12 20Z"/>
            @break
        @case('rings')
            <circle cx="9" cy="14" r="5.5"/><circle cx="15" cy="14" r="5.5"/><path d="m10.5 4.5 1.5-2 1.5 2-1.5 2Z"/>
            @break
    @endswitch
</svg>
