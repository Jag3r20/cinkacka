<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Livewire\Volt\Component;

new class extends Component
{
    public Invoice $invoice;

    public function mount(Invoice $invoice): void
    {
        $this->authorize('view', $invoice);
        $this->invoice = $invoice->load('items', 'client');
    }

    public function markAsSent(): void
    {
        $this->authorize('update', $this->invoice);
        $this->invoice->update(['status' => InvoiceStatus::Sent]);
    }

    public function markAsPaid(): void
    {
        $this->authorize('update', $this->invoice);
        $this->invoice->update([
            'status' => InvoiceStatus::Paid,
            'paid_date' => now()->toDateString(),
        ]);
    }

    public function cancel(): void
    {
        $this->authorize('update', $this->invoice);
        $this->invoice->update(['status' => InvoiceStatus::Cancelled]);
    }
}; ?>

<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            @php($isOverdue = $invoice->isOverdue())
            <x-status-badge :tone="$isOverdue ? 'overdue' : $invoice->status->value" class="px-3 py-1.5 text-[13px]">
                {{ $isOverdue ? __('Po splatnosti') : $invoice->status->label() }}
            </x-status-badge>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($invoice->status === \App\Enums\InvoiceStatus::Draft)
                <a href="{{ route('invoices.edit', $invoice) }}" wire:navigate class="btn-secondary btn-sm">
                    {{ __('Upravit') }}
                </a>
                <button type="button" wire:click="markAsSent" class="btn-secondary btn-sm">
                    {{ __('Oznacit jako vystavenou') }}
                </button>
            @endif

            @if ($invoice->status !== \App\Enums\InvoiceStatus::Paid && $invoice->status !== \App\Enums\InvoiceStatus::Cancelled)
                <button type="button" wire:click="markAsPaid" class="btn-secondary btn-sm border-emerald-300 text-emerald-800 hover:border-emerald-600 dark:border-emerald-500/40 dark:text-emerald-300">
                    {{ __('Oznacit jako zaplacenou') }}
                </button>
                <button type="button" wire:click="cancel" wire:confirm="{{ __('Opravdu zrušit tuto fakturu?') }}" class="row-action-danger px-4 py-2 text-[13px]">
                    {{ __('Zrušit') }}
                </button>
            @endif

            <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn-primary btn-sm">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3v10m0 0 4-4m-4 4-4-4M4 16h12"/></svg>
                {{ __('Stáhnout PDF') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="card-soft p-6">
            <p class="eyebrow mb-3">{{ __('Klient') }}</p>
            <p class="font-display text-lg font-semibold text-ink dark:text-white">{{ $invoice->client->name }}</p>
            <div class="mt-1 space-y-0.5 text-sm text-gray-600 dark:text-gray-300">
                @if ($invoice->client->address_street)
                    <p>{{ $invoice->client->address_street }}</p>
                @endif
                @if ($invoice->client->address_city || $invoice->client->address_zip)
                    <p>{{ $invoice->client->address_zip }} {{ $invoice->client->address_city }}</p>
                @endif
                @if ($invoice->client->ico)
                    <p>{{ __('IČO') }}: {{ $invoice->client->ico }}</p>
                @endif
            </div>
        </div>

        <dl class="card-soft grid grid-cols-2 gap-x-6 gap-y-4 p-6 text-sm">
            <div>
                <dt class="eyebrow">{{ __('Vystaveno') }}</dt>
                <dd class="mt-1.5 font-semibold tabular-nums text-ink dark:text-white">{{ $invoice->issue_date->format('d.m.Y') }}</dd>
            </div>
            <div>
                <dt class="eyebrow">{{ __('Splatnost') }}</dt>
                <dd class="mt-1.5 font-semibold tabular-nums text-ink dark:text-white">{{ $invoice->due_date->format('d.m.Y') }}</dd>
            </div>
            @if ($invoice->paid_date)
                <div>
                    <dt class="eyebrow">{{ __('Zaplaceno') }}</dt>
                    <dd class="mt-1.5 font-semibold tabular-nums text-ink dark:text-white">{{ $invoice->paid_date->format('d.m.Y') }}</dd>
                </div>
            @endif
            @if ($invoice->variable_symbol)
                <div>
                    <dt class="eyebrow">{{ __('VS') }}</dt>
                    <dd class="mt-1.5 font-semibold tabular-nums text-ink dark:text-white">{{ $invoice->variable_symbol }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="-mx-6 overflow-x-auto sm:-mx-8">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('Popis') }}</th>
                    <th class="text-right">{{ __('Množství') }}</th>
                    <th class="text-right">{{ __('Cena/MJ') }}</th>
                    <th class="text-right">{{ __('DPH %') }}</th>
                    <th class="text-right">{{ __('Celkem') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td class="text-ink dark:text-gray-100">{{ $item->description }}</td>
                        <td class="num">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') ?: '0' }} {{ $item->unit }}</td>
                        <td class="num">{{ number_format((float) $item->unit_price, 2, ',', ' ') }}</td>
                        <td class="num">{{ (float) $item->vat_rate }}%</td>
                        <td class="num strong">{{ number_format($item->lineTotal(), 2, ',', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex justify-end">
        <dl class="card-dark w-full max-w-sm space-y-2 p-6 text-sm">
            <div class="relative flex justify-between">
                <dt class="text-brand-200">{{ __('Základ') }}</dt>
                <dd class="tabular-nums text-white">{{ number_format((float) $invoice->subtotal, 2, ',', ' ') }} {{ $invoice->currency }}</dd>
            </div>
            <div class="relative flex justify-between">
                <dt class="text-brand-200">{{ __('DPH') }}</dt>
                <dd class="tabular-nums text-white">{{ number_format((float) $invoice->vat_total, 2, ',', ' ') }} {{ $invoice->currency }}</dd>
            </div>
            <div class="relative mt-2 flex items-end justify-between border-t border-white/15 pt-4">
                <dt class="text-[11px] font-semibold uppercase tracking-eyebrow text-brand-200">{{ __('Celkem') }}</dt>
                <dd class="font-display text-2xl font-semibold tracking-tight tabular-nums text-white">{{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}</dd>
            </div>
        </dl>
    </div>

    @if ($invoice->note)
        <div>
            <p class="eyebrow mb-2">{{ __('Poznámka') }}</p>
            <p class="whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">{{ $invoice->note }}</p>
        </div>
    @endif

    <div>
        <a href="{{ route('invoices.index') }}" wire:navigate class="link-muted">
            &larr; {{ __('Zpět na seznam') }}
        </a>
    </div>
</div>
