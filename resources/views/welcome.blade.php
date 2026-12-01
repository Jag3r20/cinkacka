<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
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

            <div class="relative mx-auto flex min-h-screen max-w-5xl flex-col px-6 py-10">
                <header class="flex items-center justify-between">
                    <x-wordmark />

                    <nav class="flex items-center gap-2">
                        @auth
                            <a href="{{ route('dashboard') }}" wire:navigate class="btn-secondary btn-sm">{{ __('Dashboard') }}</a>
                        @else
                            <a href="{{ route('login') }}" wire:navigate class="btn-secondary btn-sm">{{ __('Log in') }}</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" wire:navigate class="btn-primary btn-sm">{{ __('Register') }}</a>
                            @endif
                        @endauth
                    </nav>
                </header>

                <main class="my-auto max-w-2xl py-16">
                    <p class="eyebrow">{{ __('Self-hosted fakturace') }}</p>
                    <h1 class="mt-4 font-display text-4xl font-semibold leading-[1.05] tracking-tightest text-ink sm:text-6xl dark:text-white">
                        {{ __('Faktury a náklady,') }} <span class="accent-word">{{ __('pod vaší kontrolou.') }}</span>
                    </h1>
                    <span class="accent-rule mt-6"></span>

                    <p class="mt-6 max-w-lg text-base leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ __('Cinkačka je jednoduchá fakturační appka, kterou si hostujete sami — vaše data, váš server, žádné měsíční poplatky.') }}
                    </p>

                    <div class="mt-10 flex flex-wrap items-center gap-4">
                        @auth
                            <a href="{{ route('dashboard') }}" wire:navigate class="btn-primary">{{ __('Přejít do appky') }} &rarr;</a>
                        @else
                            <a href="{{ route('register') }}" wire:navigate class="btn-primary">{{ __('Začít fakturovat') }} &rarr;</a>
                            <a href="{{ route('login') }}" wire:navigate class="btn-secondary">{{ __('Log in') }}</a>
                        @endauth
                    </div>
                </main>

                <footer class="py-6 text-xs text-gray-500 dark:text-gray-400">
                    Cinkačka · self-hosted fakturace
                </footer>
            </div>
        </div>
    </body>
</html>
