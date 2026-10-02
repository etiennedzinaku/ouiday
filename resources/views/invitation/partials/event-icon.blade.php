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
            {{-- Assiette entre fourchette et couteau (neutre : pas de toast, qui gêne certaines familles). --}}
            <path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM3.5 3v5.5a1.5 1.5 0 0 0 3 0V3M5 3v18M19.5 21V3c-1.7 1-2.5 3-2.5 6v4h2.5"/>
            @break
        @default
            <path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/>
    @endswitch
</svg>
