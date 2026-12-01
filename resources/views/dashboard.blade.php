<x-app-layout>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Přehled')">
            {{ __('Dashboard') }}
            <x-slot name="actions">
                <a href="{{ route('expenses.create') }}" wire:navigate class="btn-secondary">{{ __('Nový náklad') }}</a>
                <a href="{{ route('invoices.create') }}" wire:navigate class="btn-primary">{{ __('Nová faktura') }}</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="card p-6 sm:p-8">
                <livewire:dashboard.yearly-chart />
            </div>

            <livewire:dashboard.summary />
        </div>
    </div>
</x-app-layout>
