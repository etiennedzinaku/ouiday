{{-- Icône fine (trait) selon le type d'événement. --}}
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($type)
        @case(\App\Enums\EventType::Dot)
            {{-- Calebasse et présents de la dot. --}}
            <path d="M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-2-3-5-3-5-1s3 1 5 1c2 0 5 1 5-1s-3-2-5 1"/>
            @break
        @case(\App\Enums\EventType::Mairie)
            <path d="M3 21h18M5 21V10M19 21V10M9 21V10M15 21V10M3 10h18L12 3 3 10z"/>
            @break
        @case(\App\Enums\EventType::Religieux)
            <path d="M12 2v5M9.5 4.5h5M6 21V12l6-5 6 5v9M4 21h16M10 21v-4a2 2 0 0 1 4 0v4"/>
            @break
        @case(\App\Enums\EventType::Reception)
            {{-- Deux flûtes qui trinquent. --}}
            <path d="M8 3h5l-1 6a3 3 0 0 1-3 2.5A3 3 0 0 1 6 9L8 3zM9 11.5V20M6.5 20h5M16 3h-1M15.5 8a3 3 0 0 0 2.5 2.6L19 4M18 10.6V20M15.5 20h5"/>
            @break
        @default
            <path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/>
    @endswitch
</svg>
