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

<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <p class="text-sm text-gray-500">{{ __('Nezaplacené faktury') }}</p>
            <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $this->stats['unpaid_count'] }}</p>
            <p class="text-sm text-gray-500">{{ number_format((float) $this->stats['unpaid_total'], 2, ',', ' ') }} CZK</p>
        </div>
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <p class="text-sm text-gray-500">{{ __('Po splatnosti') }}</p>
            <p class="text-2xl font-semibold text-red-600">{{ $this->stats['overdue_count'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <p class="text-sm text-gray-500">{{ __('Zaplaceno tento měsíc') }}</p>
            <p class="text-2xl font-semibold text-green-600">{{ number_format((float) $this->stats['paid_this_month'], 2, ',', ' ') }} CZK</p>
        </div>
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <p class="text-sm text-gray-500">{{ __('Náklady tento měsíc') }}</p>
            <p class="text-2xl font-semibold text-orange-600">{{ number_format((float) $this->stats['expenses_this_month'], 2, ',', ' ') }} CZK</p>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-800 dark:text-gray-200">{{ __('Poslední faktury') }}</h3>
            <a href="{{ route('invoices.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">
                {{ __('Zobrazit vše') }}
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <tbody class="divide-y dark:divide-gray-700">
                    @forelse ($this->recentInvoices as $invoice)
                        <tr wire:key="recent-{{ $invoice->id }}">
                            <td class="py-2 pr-4">
                                <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="hover:underline font-medium text-gray-900 dark:text-gray-100">
                                    {{ $invoice->number }}
                                </a>
                            </td>
                            <td class="py-2 pr-4 text-gray-600 dark:text-gray-400">{{ $invoice->client->name }}</td>
                            <td class="py-2 pr-4 text-gray-600 dark:text-gray-400">{{ $invoice->issue_date->format('d.m.Y') }}</td>
                            <td class="py-2 pr-4 text-right text-gray-900 dark:text-gray-100">
                                {{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}
                            </td>
                            <td class="py-2 pr-4">{{ $invoice->status->label() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-6 text-center text-gray-500">
                                {{ __('Zatím žádné faktury.') }}
                                <a href="{{ route('invoices.create') }}" wire:navigate class="text-indigo-600 hover:underline">{{ __('Vytvořit první fakturu') }}</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
