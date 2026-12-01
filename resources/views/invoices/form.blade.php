<x-app-layout>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Fakturace')">
            {{ isset($invoice) ? __('Upravit fakturu') : __('Nová faktura') }}
        </x-page-header>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-6 sm:p-8">
                <livewire:invoices.form :invoice="$invoice ?? null" />
            </div>
        </div>
    </div>
</x-app-layout>
