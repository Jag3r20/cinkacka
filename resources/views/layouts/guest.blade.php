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
    <body class="font-sans antialiased text-ink dark:text-gray-100">
        <div class="hero-bg relative min-h-screen overflow-hidden">
            <div aria-hidden="true" class="ornament-dots pointer-events-none absolute -right-10 top-24 h-72 w-72 rounded-full text-brand-500/30 dark:text-brand-300/25 [mask-image:radial-gradient(circle,black_35%,transparent_70%)]"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -left-24 bottom-[-6rem] h-80 w-80 rounded-full border border-brand-200/70 dark:border-night-line"></div>

            <div class="relative mx-auto flex min-h-screen max-w-md flex-col px-6 py-10">
                <a href="/" wire:navigate class="self-start rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <x-wordmark />
                </a>

                <div class="my-auto w-full pt-10">
                    <div class="rounded-panel border border-gray-200 bg-white/90 p-8 shadow-[0_40px_80px_-40px_rgba(5,10,68,0.35)] backdrop-blur sm:p-10 dark:border-night-line dark:bg-night-surface/80 dark:shadow-none">
                        {{ $slot }}
                    </div>
                </div>

                <p class="mt-10 text-xs text-gray-500 dark:text-gray-400">Cinkačka · self-hosted fakturace</p>
            </div>
        </div>
    </body>
</html>
