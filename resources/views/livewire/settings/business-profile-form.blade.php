<?php

use App\Models\BusinessProfile;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $ico = '';
    public string $dic = '';
    public string $address_street = '';
    public string $address_city = '';
    public string $address_zip = '';
    public string $address_country = 'Česká republika';
    public string $email = '';
    public string $phone = '';
    public string $website = '';
    public string $bank_account_number = '';
    public string $bank_iban = '';
    public string $bank_swift = '';
    public int $default_due_days = 14;
    public string $default_currency = 'CZK';
    public bool $is_vat_payer = false;

    public function mount(): void
    {
        $profile = Auth::user()->businessProfile;

        if ($profile) {
            $this->name = $profile->name;
            $this->ico = (string) $profile->ico;
            $this->dic = (string) $profile->dic;
            $this->address_street = (string) $profile->address_street;
            $this->address_city = (string) $profile->address_city;
            $this->address_zip = (string) $profile->address_zip;
            $this->address_country = $profile->address_country;
            $this->email = (string) $profile->email;
            $this->phone = (string) $profile->phone;
            $this->website = (string) $profile->website;
            $this->bank_account_number = (string) $profile->bank_account_number;
            $this->bank_iban = (string) $profile->bank_iban;
            $this->bank_swift = (string) $profile->bank_swift;
            $this->default_due_days = $profile->default_due_days;
            $this->default_currency = $profile->default_currency;
            $this->is_vat_payer = $profile->is_vat_payer;
        } else {
            $this->email = Auth::user()->email;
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
            'website' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:255'],
            'bank_iban' => ['nullable', 'string', 'max:255'],
            'bank_swift' => ['nullable', 'string', 'max:20'],
            'default_due_days' => ['required', 'integer', 'min:0', 'max:365'],
            'default_currency' => ['required', 'string', 'size:3'],
            'is_vat_payer' => ['boolean'],
        ]);

        Auth::user()->businessProfile()->updateOrCreate(
            ['user_id' => Auth::id()],
            $data
        );

        session()->flash('status', __('Údaje byly uloženy.'));
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="sm:col-span-2">
            <x-input-label for="name" :value="__('Název firmy / jméno OSVČ')" />
            <x-text-input wire:model="name" id="name" class="block mt-1.5 w-full" type="text" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="ico" :value="__('IČO')" />
            <x-text-input wire:model="ico" id="ico" class="block mt-1.5 w-full" type="text" />
            <x-input-error :messages="$errors->get('ico')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="dic" :value="__('DIČ')" />
            <x-text-input wire:model="dic" id="dic" class="block mt-1.5 w-full" type="text" />
            <x-input-error :messages="$errors->get('dic')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="address_street" :value="__('Ulice a číslo')" />
            <x-text-input wire:model="address_street" id="address_street" class="block mt-1.5 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="address_city" :value="__('Město')" />
            <x-text-input wire:model="address_city" id="address_city" class="block mt-1.5 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="address_zip" :value="__('PSČ')" />
            <x-text-input wire:model="address_zip" id="address_zip" class="block mt-1.5 w-full" type="text" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="address_country" :value="__('Země')" />
            <x-text-input wire:model="address_country" id="address_country" class="block mt-1.5 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="email" :value="__('E-mail')" />
            <x-text-input wire:model="email" id="email" class="block mt-1.5 w-full" type="email" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('Telefon')" />
            <x-text-input wire:model="phone" id="phone" class="block mt-1.5 w-full" type="text" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="website" :value="__('Web')" />
            <x-text-input wire:model="website" id="website" class="block mt-1.5 w-full" type="text" />
        </div>

        <div class="sm:col-span-2 border-t border-gray-100 pt-5 dark:border-night-line">
            <x-input-label for="bank_account_number" :value="__('Číslo účtu')" />
            <x-text-input wire:model="bank_account_number" id="bank_account_number" class="block mt-1.5 w-full" type="text" placeholder="123456789/0100" />
        </div>

        <div>
            <x-input-label for="bank_iban" :value="__('IBAN')" />
            <x-text-input wire:model="bank_iban" id="bank_iban" class="block mt-1.5 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="bank_swift" :value="__('SWIFT/BIC')" />
            <x-text-input wire:model="bank_swift" id="bank_swift" class="block mt-1.5 w-full" type="text" />
        </div>

        <div class="border-t border-gray-100 pt-5 dark:border-night-line">
            <x-input-label for="default_due_days" :value="__('Výchozí splatnost (dní)')" />
            <x-text-input wire:model="default_due_days" id="default_due_days" class="block mt-1.5 w-full" type="number" min="0" />
            <x-input-error :messages="$errors->get('default_due_days')" class="mt-2" />
        </div>

        <div class="border-t border-gray-100 pt-5 dark:border-night-line">
            <x-input-label for="default_currency" :value="__('Výchozí měna')" />
            <x-text-input wire:model="default_currency" id="default_currency" class="block mt-1.5 w-full" type="text" maxlength="3" />
            <x-input-error :messages="$errors->get('default_currency')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <label class="inline-flex items-center gap-2.5">
                <input type="checkbox" wire:model="is_vat_payer" class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-night-line dark:bg-night dark:focus:ring-offset-night-surface">
                <span class="text-sm text-gray-600 dark:text-gray-300">{{ __('Jsem plátce DPH') }}</span>
            </label>
        </div>
    </div>

    <div class="border-t border-gray-100 pt-6 dark:border-night-line">
        <x-primary-button>{{ __('Uložit') }}</x-primary-button>
    </div>
</form>
