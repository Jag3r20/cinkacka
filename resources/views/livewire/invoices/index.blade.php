<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function invoices()
    {
        return Auth::user()->invoices()
            ->with('client')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('number', 'like', "%{$this->search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('issue_date')
            ->orderByDesc('number')
            ->paginate(15);
    }

    public function markAsPaid(Invoice $invoice): void
    {
        $this->authorize('update', $invoice);

        $invoice->update([
            'status' => InvoiceStatus::Paid,
            'paid_date' => now()->toDateString(),
        ]);
    }

    public function delete(Invoice $invoice): void
    {
        $this->authorize('delete', $invoice);

        $invoice->delete();
    }

    public function statuses(): array
    {
        return InvoiceStatus::cases();
    }
}; ?>

<div>
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Hledat číslo faktury nebo klienta...') }}"
                class="w-64 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
            >

            <select wire:model.live="status" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">{{ __('Všechny stavy') }}</option>
                @foreach ($this->statuses() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>

        <a href="{{ route('invoices.create') }}" wire:navigate
           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 shrink-0">
            {{ __('Nová faktura') }}
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pr-4">{{ __('Číslo') }}</th>
                    <th class="py-2 pr-4">{{ __('Klient') }}</th>
                    <th class="py-2 pr-4">{{ __('Vystaveno') }}</th>
                    <th class="py-2 pr-4">{{ __('Splatnost') }}</th>
                    <th class="py-2 pr-4 text-right">{{ __('Celkem') }}</th>
                    <th class="py-2 pr-4">{{ __('Stav') }}</th>
                    <th class="py-2 pr-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y dark:divide-gray-700">
                @forelse ($this->invoices as $invoice)
                    <tr wire:key="invoice-{{ $invoice->id }}">
                        <td class="py-3 pr-4 font-medium text-gray-900 dark:text-gray-100">
                            <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="hover:underline">
                                {{ $invoice->number }}
                            </a>
                        </td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $invoice->client->name }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $invoice->issue_date->format('d.m.Y') }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $invoice->due_date->format('d.m.Y') }}</td>
                        <td class="py-3 pr-4 text-right text-gray-900 dark:text-gray-100">
                            {{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}
                        </td>
                        <td class="py-3 pr-4">
                            @php($isOverdue = $invoice->isOverdue())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                @if($isOverdue) bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                                @else
                                    @switch($invoice->status)
                                        @case(\App\Enums\InvoiceStatus::Paid) bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 @break
                                        @case(\App\Enums\InvoiceStatus::Sent) bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 @break
                                        @case(\App\Enums\InvoiceStatus::Cancelled) bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 @break
                                        @default bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300
                                    @endswitch
                                @endif
                            ">
                                {{ $isOverdue ? __('Po splatnosti') : $invoice->status->label() }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 text-right space-x-3 whitespace-nowrap">
                            @if ($invoice->status !== \App\Enums\InvoiceStatus::Paid)
                                <button type="button" wire:click="markAsPaid({{ $invoice->id }})" class="text-green-600 hover:underline">
                                    {{ __('Zaplaceno') }}
                                </button>
                            @endif
                            <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="text-indigo-600 hover:underline">PDF</a>
                            <button
                                type="button"
                                wire:click="delete({{ $invoice->id }})"
                                wire:confirm="{{ __('Opravdu smazat tuto fakturu?') }}"
                                class="text-red-600 hover:underline"
                            >
                                {{ __('Smazat') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-gray-500">
                            {{ __('Žádné faktury.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->invoices->links() }}
    </div>
</div>
