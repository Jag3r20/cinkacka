<?php

use App\Models\Client;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function clients()
    {
        return Auth::user()->clients()
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(15);
    }

    public function delete(Client $client): void
    {
        $this->authorize('delete', $client);

        if ($client->invoices()->exists()) {
            session()->flash('error', 'Klienta nelze smazat, má vystavené faktury.');

            return;
        }

        $client->delete();
    }
}; ?>

<div>
    <div class="flex items-center justify-between gap-4 mb-6">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="{{ __('Hledat klienta...') }}"
            class="w-full max-w-sm rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
        >

        <a href="{{ route('clients.create') }}" wire:navigate
           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 shrink-0">
            {{ __('Nový klient') }}
        </a>
    </div>

    @if (session('error'))
        <div class="mb-4 text-sm text-red-600">{{ session('error') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pr-4">{{ __('Název') }}</th>
                    <th class="py-2 pr-4">{{ __('IČO') }}</th>
                    <th class="py-2 pr-4">{{ __('E-mail') }}</th>
                    <th class="py-2 pr-4">{{ __('Město') }}</th>
                    <th class="py-2 pr-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y dark:divide-gray-700">
                @forelse ($this->clients as $client)
                    <tr wire:key="client-{{ $client->id }}">
                        <td class="py-3 pr-4 font-medium text-gray-900 dark:text-gray-100">
                            <a href="{{ route('clients.edit', $client) }}" wire:navigate class="hover:underline">
                                {{ $client->name }}
                            </a>
                        </td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $client->ico ?: '—' }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $client->email ?: '—' }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $client->address_city ?: '—' }}</td>
                        <td class="py-3 pr-4 text-right space-x-3">
                            <a href="{{ route('clients.edit', $client) }}" wire:navigate class="text-indigo-600 hover:underline">
                                {{ __('Upravit') }}
                            </a>
                            <button
                                type="button"
                                wire:click="delete({{ $client->id }})"
                                wire:confirm="{{ __('Opravdu smazat tohoto klienta?') }}"
                                class="text-red-600 hover:underline"
                            >
                                {{ __('Smazat') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-gray-500">
                            {{ __('Žádní klienti.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->clients->links() }}
    </div>
</div>
