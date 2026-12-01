<?php

use App\Enums\ExpenseStatus;
use App\Enums\InvoiceStatus;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;

new class extends Component
{
    #[Computed]
    public function stats(): array
    {
        $invoices = Auth::user()->invoices();
        $expenses = Auth::user()->expenses();

        return [
            'unpaid_count' => (clone $invoices)->whereIn('status', [InvoiceStatus::Sent])->count(),
            'unpaid_total' => (clone $invoices)->whereIn('status', [InvoiceStatus::Sent])->sum('total'),
            'overdue_count' => (clone $invoices)->where('status', InvoiceStatus::Sent)->where('due_date', '<', now()->toDateString())->count(),
            'paid_this_month' => (clone $invoices)->where('status', InvoiceStatus::Paid)
                ->whereBetween('paid_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('total'),
            'expenses_this_month' => (clone $expenses)->where('status', '!=', ExpenseStatus::Cancelled)
                ->whereBetween('issue_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('total'),
        ];
    }

    #[Computed]
    public function recentInvoices()
    {
        return Auth::user()->invoices()
            ->with('client')
            ->orderByDesc('issue_date')
            ->orderByDesc('number')
            ->limit(5)
            ->get();
    }
}; ?>

<div class="space-y-8">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card-soft p-6">
            <p class="eyebrow">{{ __('Nezaplacené faktury') }}</p>
            <p class="mt-4 font-display text-4xl font-semibold tracking-tightest text-ink dark:text-white">{{ $this->stats['unpaid_count'] }}</p>
            <p class="mt-1 text-sm tabular-nums text-gray-500 dark:text-gray-400">{{ number_format((float) $this->stats['unpaid_total'], 2, ',', ' ') }} CZK</p>
        </div>
        <div class="card-soft p-6">
            <p class="eyebrow">{{ __('Po splatnosti') }}</p>
            <p class="mt-4 font-display text-4xl font-semibold tracking-tightest text-red-600 dark:text-red-400">{{ $this->stats['overdue_count'] }}</p>
        </div>
        <div class="card-soft p-6">
            <p class="eyebrow">{{ __('Zaplaceno tento měsíc') }}</p>
            <p class="mt-4 font-display text-2xl font-semibold tracking-tight tabular-nums text-emerald-700 dark:text-emerald-300">{{ number_format((float) $this->stats['paid_this_month'], 2, ',', ' ') }} CZK</p>
        </div>
        <div class="card-soft p-6">
            <p class="eyebrow">{{ __('Náklady tento měsíc') }}</p>
            <p class="mt-4 font-display text-2xl font-semibold tracking-tight tabular-nums text-orange-700 dark:text-orange-300">{{ number_format((float) $this->stats['expenses_this_month'], 2, ',', ' ') }} CZK</p>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-end justify-between gap-4 px-6 pb-5 pt-6 sm:px-8">
            <div>
                <p class="eyebrow">{{ __('Aktivita') }}</p>
                <h3 class="section-title mt-2">{{ __('Poslední faktury') }}</h3>
            </div>
            <a href="{{ route('invoices.index') }}" wire:navigate class="link text-sm">
                {{ __('Zobrazit vše') }} &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <tbody>
                    @forelse ($this->recentInvoices as $invoice)
                        <tr wire:key="recent-{{ $invoice->id }}">
                            <td class="strong">
                                <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="hover:text-brand-600 hover:underline underline-offset-4 dark:hover:text-brand-300">
                                    {{ $invoice->number }}
                                </a>
                            </td>
                            <td>{{ $invoice->client->name }}</td>
                            <td class="tabular-nums">{{ $invoice->issue_date->format('d.m.Y') }}</td>
                            <td class="num strong">
                                {{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}
                            </td>
                            <td class="text-right">
                                <x-status-badge :tone="$invoice->status->value">{{ $invoice->status->label() }}</x-status-badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-12 text-center text-gray-500 dark:text-gray-400">
                                {{ __('Zatím žádné faktury.') }}
                                <a href="{{ route('invoices.create') }}" wire:navigate class="link">{{ __('Vytvořit první fakturu') }}</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
