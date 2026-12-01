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
    <div class="mb-6 flex items-center justify-between gap-4">
        <label class="relative w-full max-w-sm">
            <span class="sr-only">{{ __('Hledat') }}</span>
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="9" r="5.5"/><path d="m13.5 13.5 3.5 3.5"/></svg>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Hledat klienta...') }}"
                class="field field-pill w-full ps-11"
            >
        </label>

        <a href="{{ route('clients.create') }}" wire:navigate class="btn-primary shrink-0">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>
            {{ __('Nový klient') }}
        </a>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700 dark:bg-red-500/15 dark:text-red-300">{{ session('error') }}</div>
    @endif

    <div class="-mx-6 overflow-x-auto sm:-mx-8">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('Název') }}</th>
                    <th>{{ __('IČO') }}</th>
                    <th>{{ __('E-mail') }}</th>
                    <th>{{ __('Město') }}</th>
                    <th><span class="sr-only">{{ __('Akce') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->clients as $client)
                    <tr wire:key="client-{{ $client->id }}">
                        <td class="strong">
                            <a href="{{ route('clients.edit', $client) }}" wire:navigate class="inline-flex items-center gap-3 hover:text-brand-600 dark:hover:text-brand-300">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-brand-200 bg-lavender font-display text-sm font-semibold uppercase text-brand-600 dark:border-night-line dark:bg-night-raised dark:text-brand-200" aria-hidden="true">{{ mb_substr($client->name, 0, 1) }}</span>
                                {{ $client->name }}
                            </a>
                        </td>
                        <td class="tabular-nums">{{ $client->ico ?: '—' }}</td>
                        <td>{{ $client->email ?: '—' }}</td>
                        <td>{{ $client->address_city ?: '—' }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                <a href="{{ route('clients.edit', $client) }}" wire:navigate class="row-action-brand">
                                    {{ __('Upravit') }}
                                </a>
                                <button
                                    type="button"
                                    wire:click="delete({{ $client->id }})"
                                    wire:confirm="{{ __('Opravdu smazat tohoto klienta?') }}"
                                    class="row-action-danger"
                                >
                                    {{ __('Smazat') }}
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-16 text-center text-gray-500 dark:text-gray-400">
                            {{ __('Žádní klienti.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $this->clients->links() }}
    </div>
</div>
