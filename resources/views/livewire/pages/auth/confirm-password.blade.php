<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <p class="eyebrow">{{ __('Potvrzení') }}</p>
    <h1 class="mt-3 font-display text-4xl font-semibold leading-[1.02] tracking-tightest text-ink sm:text-[44px] dark:text-white">{{ __('Ještě') }} <span class="accent-word">{{ __('jednou.') }}</span></h1>
    <span class="accent-rule mt-5"></span>

    <p class="mt-6 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    <form wire:submit="confirmPassword" class="mt-8 space-y-5">
        <div>
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model="password"
                          id="password"
                          class="block mt-1.5 w-full"
                          type="password"
                          name="password"
                          required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full py-3 text-[15px]">
            {{ __('Confirm') }}
        </x-primary-button>
    </form>
</div>
