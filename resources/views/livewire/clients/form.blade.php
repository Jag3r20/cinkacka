<?php

use App\Models\Client;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public ?Client $client = null;

    public string $name = '';
    public string $ico = '';
    public string $dic = '';
    public string $address_street = '';
    public string $address_city = '';
    public string $address_zip = '';
    public string $address_country = 'Česká republika';
    public string $email = '';
    public string $phone = '';
    public string $note = '';

    public function mount(?Client $client = null): void
    {
        if ($client && $client->exists) {
            $this->authorize('update', $client);

            $this->client = $client;
            $this->name = $client->name;
            $this->ico = (string) $client->ico;
            $this->dic = (string) $client->dic;
            $this->address_street = (string) $client->address_street;
            $this->address_city = (string) $client->address_city;
            $this->address_zip = (string) $client->address_zip;
            $this->address_country = $client->address_country;
            $this->email = (string) $client->email;
            $this->phone = (string) $client->phone;
            $this->note = (string) $client->note;
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'ico' => ['nullable', 'string', 'max:50'],
            'dic' => ['nullable', 'string', 'max:50'],
            'address_street' => ['nullable', 'string', 'max:255'],
            'address_city' => ['nullable', 'string', 'max:255'],
            'address_zip' => ['nullable', 'string', 'max:20'],
            'address_country' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($this->client) {
            $this->authorize('update', $this->client);
            $this->client->update($data);
        } else {
            Auth::user()->clients()->create($data);
        }

        $this->redirect(route('clients.index'), navigate: true);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <x-input-label for="name" :value="__('Název / jméno')" />
            <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="ico" :value="__('IČO')" />
            <x-text-input wire:model="ico" id="ico" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('ico')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="dic" :value="__('DIČ')" />
            <x-text-input wire:model="dic" id="dic" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('dic')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="address_street" :value="__('Ulice a číslo')" />
            <x-text-input wire:model="address_street" id="address_street" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('address_street')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="address_city" :value="__('Město')" />
            <x-text-input wire:model="address_city" id="address_city" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('address_city')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="address_zip" :value="__('PSČ')" />
            <x-text-input wire:model="address_zip" id="address_zip" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('address_zip')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="address_country" :value="__('Země')" />
            <x-text-input wire:model="address_country" id="address_country" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('address_country')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" :value="__('E-mail')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('Telefon')" />
            <x-text-input wire:model="phone" id="phone" class="block mt-1 w-full" type="text" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="note" :value="__('Interní poznámka')" />
            <textarea wire:model="note" id="note" rows="3"
                class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
            <x-input-error :messages="$errors->get('note')" class="mt-2" />
        </div>
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ __('Uložit') }}</x-primary-button>
        <a href="{{ route('clients.index') }}" wire:navigate class="text-sm text-gray-600 dark:text-gray-400 hover:underline">
            {{ __('Zpět na seznam') }}
        </a>
    </div>
</form>
