<?php

use App\Enums\ExpenseStatus;
use App\Models\Expense;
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
    public function expenses()
    {
        return Auth::user()->expenses()
            ->when($this->search !== '', fn ($q) => $q->where('supplier_name', 'like', "%{$this->search}%"))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function markAsPaid(Expense $expense): void
    {
        $this->authorize('update', $expense);

        $expense->update([
            'status' => ExpenseStatus::Paid,
            'paid_date' => now()->toDateString(),
        ]);
    }

    public function delete(Expense $expense): void
    {
        $this->authorize('delete', $expense);

        if ($expense->attachment_path) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($expense->attachment_path);
        }

        $expense->delete();
    }

    public function statuses(): array
    {
        return ExpenseStatus::cases();
    }
}; ?>

<div>
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Hledat dodavatele...') }}"
                class="w-64 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
            >

            <select wire:model.live="status" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">{{ __('Všechny stavy') }}</option>
                @foreach ($this->statuses() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>

        <a href="{{ route('expenses.create') }}" wire:navigate
           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 shrink-0">
            {{ __('Nový náklad') }}
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pr-4">{{ __('Dodavatel') }}</th>
                    <th class="py-2 pr-4">{{ __('Č. dokladu') }}</th>
                    <th class="py-2 pr-4">{{ __('Kategorie') }}</th>
                    <th class="py-2 pr-4">{{ __('Vystaveno') }}</th>
                    <th class="py-2 pr-4">{{ __('Splatnost') }}</th>
                    <th class="py-2 pr-4 text-right">{{ __('Celkem') }}</th>
                    <th class="py-2 pr-4">{{ __('Stav') }}</th>
                    <th class="py-2 pr-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y dark:divide-gray-700">
                @forelse ($this->expenses as $expense)
                    <tr wire:key="expense-{{ $expense->id }}">
                        <td class="py-3 pr-4 font-medium text-gray-900 dark:text-gray-100">
                            <a href="{{ route('expenses.edit', $expense) }}" wire:navigate class="hover:underline">
                                {{ $expense->supplier_name }}
                            </a>
                        </td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $expense->number ?: '—' }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $expense->category ?: '—' }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $expense->issue_date->format('d.m.Y') }}</td>
                        <td class="py-3 pr-4 text-gray-600 dark:text-gray-400">{{ $expense->due_date?->format('d.m.Y') ?: '—' }}</td>
                        <td class="py-3 pr-4 text-right text-gray-900 dark:text-gray-100">
                            {{ number_format((float) $expense->total, 2, ',', ' ') }} {{ $expense->currency }}
                        </td>
                        <td class="py-3 pr-4">
                            @php($isOverdue = $expense->isOverdue())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                @if($isOverdue) bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                                @else
                                    @switch($expense->status)
                                        @case(\App\Enums\ExpenseStatus::Paid) bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 @break
                                        @case(\App\Enums\ExpenseStatus::Cancelled) bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 @break
                                        @default bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200
                                    @endswitch
                                @endif
                            ">
                                {{ $isOverdue ? __('Po splatnosti') : $expense->status->label() }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 text-right space-x-3 whitespace-nowrap">
                            @if ($expense->attachment_path)
                                <a href="{{ route('expenses.attachment', $expense) }}" target="_blank" class="text-indigo-600 hover:underline">
                                    {{ __('Doklad') }}
                                </a>
                            @endif
                            @if ($expense->status !== \App\Enums\ExpenseStatus::Paid)
                                <button type="button" wire:click="markAsPaid({{ $expense->id }})" class="text-green-600 hover:underline">
                                    {{ __('Uhrazeno') }}
                                </button>
                            @endif
                            <button
                                type="button"
                                wire:click="delete({{ $expense->id }})"
                                wire:confirm="{{ __('Opravdu smazat tento náklad?') }}"
                                class="text-red-600 hover:underline"
                            >
                                {{ __('Smazat') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-6 text-center text-gray-500">
                            {{ __('Žádné náklady.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->expenses->links() }}
    </div>
</div>
