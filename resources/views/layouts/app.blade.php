<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.brand-head')
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen">
            @include('layouts.navigation')

            {{-- En-tête de page : titre serif sur fond ivoire. --}}
            @isset($header)
                <header class="mx-auto max-w-7xl px-4 pb-2 pt-10 sm:px-6 lg:px-8">
                    {{ $header }}
                </header>
            @endisset

            <main class="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
