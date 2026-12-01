<x-app-layout>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Výdaje')">
            {{ isset($expense) ? __('Upravit náklad') : __('Nový náklad') }}
        </x-page-header>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-6 sm:p-8">
                <livewire:expenses.form :expense="$expense ?? null" />
            </div>
        </div>
    </div>
</x-app-layout>
