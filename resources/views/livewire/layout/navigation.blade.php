<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-gray-200/80 bg-white/85 backdrop-blur-md dark:border-night-line dark:bg-night/85">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-[72px] items-center justify-between gap-6">
            <!-- Logo -->
            <a href="{{ route('dashboard') }}" wire:navigate class="shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <x-wordmark />
            </a>

            <!-- Navigation Links -->
            <div class="hidden flex-1 items-center justify-center gap-1 sm:flex">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </x-nav-link>
                <x-nav-link :href="route('invoices.index')" :active="request()->routeIs('invoices.*')" wire:navigate>
                    {{ __('Faktury') }}
                </x-nav-link>
                <x-nav-link :href="route('clients.index')" :active="request()->routeIs('clients.*')" wire:navigate>
                    {{ __('Klienti') }}
                </x-nav-link>
                <x-nav-link :href="route('expenses.index')" :active="request()->routeIs('expenses.*')" wire:navigate>
                    {{ __('Náklady') }}
                </x-nav-link>
            </div>

            <!-- CTA + Settings Dropdown -->
            <div class="hidden items-center gap-3 sm:flex">
                <a href="{{ route('invoices.create') }}" wire:navigate class="btn-primary btn-sm">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>
                    {{ __('Nová faktura') }}
                </a>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-full border border-gray-200 py-1 pe-3 ps-1 text-sm font-medium text-ink hover:border-gray-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:border-night-line dark:text-gray-100 dark:hover:border-brand-300 transition ease-in-out duration-150">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-lavender font-display text-sm font-semibold uppercase text-brand-600 dark:bg-night-raised dark:text-brand-200" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                            <div class="max-w-[10rem] truncate" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                            <svg class="h-4 w-4 text-gray-400" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-3 pb-2 pt-2">
                            <p class="eyebrow">{{ __('Účet') }}</p>
                            <p class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
                        </div>

                        <x-dropdown-link :href="route('settings.business-profile')" wire:navigate>
                            {{ __('Moje firma') }}
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <div class="my-1 h-px bg-gray-100 dark:bg-night-line"></div>

                        <!-- Authentication -->
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-full p-2.5 text-ink hover:bg-lavender focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-100 dark:hover:bg-night-raised transition duration-150 ease-in-out" aria-label="{{ __('Menu') }}">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h10" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-gray-100 dark:border-night-line sm:hidden">
        <div class="space-y-1 px-4 pb-3 pt-3">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('invoices.index')" :active="request()->routeIs('invoices.*')" wire:navigate>
                {{ __('Faktury') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('clients.index')" :active="request()->routeIs('clients.*')" wire:navigate>
                {{ __('Klienti') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('expenses.index')" :active="request()->routeIs('expenses.*')" wire:navigate>
                {{ __('Náklady') }}
            </x-responsive-nav-link>
            <div class="pt-2">
                <a href="{{ route('invoices.create') }}" wire:navigate class="btn-primary w-full"><svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg> {{ __('Nová faktura') }}</a>
            </div>
        </div>

        <!-- Responsive Settings Options -->
        <div class="border-t border-gray-100 px-4 pb-4 pt-4 dark:border-night-line">
            <div class="px-4">
                <div class="font-display text-base font-semibold text-ink dark:text-white" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('settings.business-profile')" wire:navigate>
                    {{ __('Moje firma') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
