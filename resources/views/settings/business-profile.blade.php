<x-app-layout>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Nastavení')">
            {{ __('Moje firma') }}
        </x-page-header>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-6 sm:p-8">
                <livewire:settings.business-profile-form />
            </div>
        </div>
    </div>
</x-app-layout>
