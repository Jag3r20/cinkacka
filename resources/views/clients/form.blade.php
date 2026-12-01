<x-app-layout>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Adresář')">
            {{ isset($client) ? __('Upravit klienta') : __('Nový klient') }}
        </x-page-header>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-6 sm:p-8">
                <livewire:clients.form :client="$client ?? null" />
            </div>
        </div>
    </div>
</x-app-layout>
