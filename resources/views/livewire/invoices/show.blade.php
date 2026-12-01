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

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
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
        </div>

        <div class="flex items-center gap-3">
            @if ($invoice->status === \App\Enums\InvoiceStatus::Draft)
                <a href="{{ route('invoices.edit', $invoice) }}" wire:navigate class="text-sm text-indigo-600 hover:underline">
                    {{ __('Upravit') }}
                </a>
                <button type="button" wire:click="markAsSent" class="text-sm text-blue-600 hover:underline">
                    {{ __('Oznacit jako vystavenou') }}
                </button>
            @endif

            @if ($invoice->status !== \App\Enums\InvoiceStatus::Paid && $invoice->status !== \App\Enums\InvoiceStatus::Cancelled)
                <button type="button" wire:click="markAsPaid" class="text-sm text-green-600 hover:underline">
                    {{ __('Oznacit jako zaplacenou') }}
                </button>
                <button type="button" wire:click="cancel" wire:confirm="{{ __('Opravdu zrušit tuto fakturu?') }}" class="text-sm text-red-600 hover:underline">
                    {{ __('Zrušit') }}
                </button>
            @endif

            <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                {{ __('Stáhnout PDF') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-1">{{ __('Klient') }}</h3>
            <p class="text-gray-900 dark:text-gray-100 font-medium">{{ $invoice->client->name }}</p>
            @if ($invoice->client->address_street)
                <p class="text-gray-600 dark:text-gray-400 text-sm">{{ $invoice->client->address_street }}</p>
            @endif
            @if ($invoice->client->address_city || $invoice->client->address_zip)
                <p class="text-gray-600 dark:text-gray-400 text-sm">{{ $invoice->client->address_zip }} {{ $invoice->client->address_city }}</p>
            @endif
            @if ($invoice->client->ico)
                <p class="text-gray-600 dark:text-gray-400 text-sm">{{ __('IČO') }}: {{ $invoice->client->ico }}</p>
            @endif
        </div>

        <div class="text-sm space-y-1">
            <div class="flex justify-between sm:justify-end sm:gap-8">
                <span class="text-gray-500">{{ __('Vystaveno') }}</span>
                <span class="text-gray-900 dark:text-gray-100">{{ $invoice->issue_date->format('d.m.Y') }}</span>
            </div>
            <div class="flex justify-between sm:justify-end sm:gap-8">
                <span class="text-gray-500">{{ __('Splatnost') }}</span>
                <span class="text-gray-900 dark:text-gray-100">{{ $invoice->due_date->format('d.m.Y') }}</span>
            </div>
            @if ($invoice->paid_date)
                <div class="flex justify-between sm:justify-end sm:gap-8">
                    <span class="text-gray-500">{{ __('Zaplaceno') }}</span>
                    <span class="text-gray-900 dark:text-gray-100">{{ $invoice->paid_date->format('d.m.Y') }}</span>
                </div>
            @endif
            @if ($invoice->variable_symbol)
                <div class="flex justify-between sm:justify-end sm:gap-8">
                    <span class="text-gray-500">{{ __('VS') }}</span>
                    <span class="text-gray-900 dark:text-gray-100">{{ $invoice->variable_symbol }}</span>
                </div>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pr-2">{{ __('Popis') }}</th>
                    <th class="py-2 pr-2 text-right">{{ __('Množství') }}</th>
                    <th class="py-2 pr-2 text-right">{{ __('Cena/MJ') }}</th>
                    <th class="py-2 pr-2 text-right">{{ __('DPH %') }}</th>
                    <th class="py-2 pr-2 text-right">{{ __('Celkem') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y dark:divide-gray-700">
                @foreach ($invoice->items as $item)
                    <tr>
                        <td class="py-2 pr-2">{{ $item->description }}</td>
                        <td class="py-2 pr-2 text-right">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') ?: '0' }} {{ $item->unit }}</td>
                        <td class="py-2 pr-2 text-right">{{ number_format((float) $item->unit_price, 2, ',', ' ') }}</td>
                        <td class="py-2 pr-2 text-right">{{ (float) $item->vat_rate }}%</td>
                        <td class="py-2 pr-2 text-right">{{ number_format($item->lineTotal(), 2, ',', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex justify-end">
        <dl class="w-full max-w-xs space-y-1 text-sm">
            <div class="flex justify-between">
                <dt class="text-gray-500">{{ __('Základ') }}</dt>
                <dd class="text-gray-900 dark:text-gray-100">{{ number_format((float) $invoice->subtotal, 2, ',', ' ') }} {{ $invoice->currency }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-gray-500">{{ __('DPH') }}</dt>
                <dd class="text-gray-900 dark:text-gray-100">{{ number_format((float) $invoice->vat_total, 2, ',', ' ') }} {{ $invoice->currency }}</dd>
            </div>
            <div class="flex justify-between font-semibold text-base border-t dark:border-gray-700 pt-1">
                <dt>{{ __('Celkem') }}</dt>
                <dd>{{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}</dd>
            </div>
        </dl>
    </div>

    @if ($invoice->note)
        <div>
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-1">{{ __('Poznámka') }}</h3>
            <p class="text-gray-700 dark:text-gray-300 text-sm whitespace-pre-line">{{ $invoice->note }}</p>
        </div>
    @endif

    <div>
        <a href="{{ route('invoices.index') }}" wire:navigate class="text-sm text-gray-600 dark:text-gray-400 hover:underline">
            {{ __('Zpět na seznam') }}
        </a>
    </div>
</div>
