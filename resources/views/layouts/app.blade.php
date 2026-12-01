<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#FFFFFF" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0B1040" media="(prefers-color-scheme: dark)">

        <title>{{ config('app.name', 'Cinkačka') }}</title>

        <!-- Fonts: Inter (UI) + Space Grotesk (nadpisy) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-white dark:bg-night">
            <livewire:layout.navigation />

            <!-- Page Heading -->
            @if (isset($header))
                <header class="relative overflow-hidden border-b border-brand-100 bg-lavender dark:border-night-line dark:bg-night-surface/40">
                    <div aria-hidden="true" class="ornament-dots pointer-events-none absolute inset-y-0 right-0 w-1/2 text-brand-500/25 dark:text-brand-300/20 [mask-image:linear-gradient(to_left,black,transparent)]"></div>
                    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="pb-20">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
