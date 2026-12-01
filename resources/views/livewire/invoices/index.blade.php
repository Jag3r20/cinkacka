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
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <label class="relative">
                <span class="sr-only">{{ __('Hledat') }}</span>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="9" r="5.5"/><path d="m13.5 13.5 3.5 3.5"/></svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Hledat číslo faktury nebo klienta...') }}"
                    class="field field-pill w-72 ps-11"
                >
            </label>

            <select wire:model.live="status" class="field field-pill pe-10 ps-4" aria-label="{{ __('Stav') }}">
                <option value="">{{ __('Všechny stavy') }}</option>
                @foreach ($this->statuses() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>

        <a href="{{ route('invoices.create') }}" wire:navigate class="btn-primary shrink-0">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>
            {{ __('Nová faktura') }}
        </a>
    </div>

    <div class="-mx-6 overflow-x-auto sm:-mx-8">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('Číslo') }}</th>
                    <th>{{ __('Klient') }}</th>
                    <th>{{ __('Vystaveno') }}</th>
                    <th>{{ __('Splatnost') }}</th>
                    <th class="text-right">{{ __('Celkem') }}</th>
                    <th>{{ __('Stav') }}</th>
                    <th><span class="sr-only">{{ __('Akce') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->invoices as $invoice)
                    <tr wire:key="invoice-{{ $invoice->id }}">
                        <td class="strong">
                            <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="hover:text-brand-600 hover:underline underline-offset-4 dark:hover:text-brand-300">
                                {{ $invoice->number }}
                            </a>
                        </td>
                        <td>{{ $invoice->client->name }}</td>
                        <td class="tabular-nums">{{ $invoice->issue_date->format('d.m.Y') }}</td>
                        <td class="tabular-nums">{{ $invoice->due_date->format('d.m.Y') }}</td>
                        <td class="num strong">
                            {{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}
                        </td>
                        <td>
                            @php($isOverdue = $invoice->isOverdue())
                            <x-status-badge :tone="$isOverdue ? 'overdue' : $invoice->status->value">
                                {{ $isOverdue ? __('Po splatnosti') : $invoice->status->label() }}
                            </x-status-badge>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                @if ($invoice->status !== \App\Enums\InvoiceStatus::Paid)
                                    <button type="button" wire:click="markAsPaid({{ $invoice->id }})" class="row-action-success">
                                        {{ __('Zaplaceno') }}
                                    </button>
                                @endif
                                <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="row-action-brand">PDF</a>
                                <button
                                    type="button"
                                    wire:click="delete({{ $invoice->id }})"
                                    wire:confirm="{{ __('Opravdu smazat tuto fakturu?') }}"
                                    class="row-action-danger"
                                >
                                    {{ __('Smazat') }}
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center text-gray-500 dark:text-gray-400">
                            {{ __('Žádné faktury.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $this->invoices->links() }}
    </div>
</div>
