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
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <label class="relative">
                <span class="sr-only">{{ __('Hledat') }}</span>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="9" r="5.5"/><path d="m13.5 13.5 3.5 3.5"/></svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Hledat dodavatele...') }}"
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

        <a href="{{ route('expenses.create') }}" wire:navigate class="btn-primary shrink-0">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>
            {{ __('Nový náklad') }}
        </a>
    </div>

    <div class="-mx-6 overflow-x-auto sm:-mx-8">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('Dodavatel') }}</th>
                    <th>{{ __('Č. dokladu') }}</th>
                    <th>{{ __('Kategorie') }}</th>
                    <th>{{ __('Vystaveno') }}</th>
                    <th>{{ __('Splatnost') }}</th>
                    <th class="text-right">{{ __('Celkem') }}</th>
                    <th>{{ __('Stav') }}</th>
                    <th><span class="sr-only">{{ __('Akce') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->expenses as $expense)
                    <tr wire:key="expense-{{ $expense->id }}">
                        <td class="strong">
                            <a href="{{ route('expenses.edit', $expense) }}" wire:navigate class="hover:text-brand-600 hover:underline underline-offset-4 dark:hover:text-brand-300">
                                {{ $expense->supplier_name }}
                            </a>
                        </td>
                        <td class="tabular-nums">{{ $expense->number ?: '—' }}</td>
                        <td>
                            @if ($expense->category)
                                <span class="inline-flex rounded-full border border-gray-200 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:border-night-line dark:text-gray-300">{{ $expense->category }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="tabular-nums">{{ $expense->issue_date->format('d.m.Y') }}</td>
                        <td class="tabular-nums">{{ $expense->due_date?->format('d.m.Y') ?: '—' }}</td>
                        <td class="num strong">
                            {{ number_format((float) $expense->total, 2, ',', ' ') }} {{ $expense->currency }}
                        </td>
                        <td>
                            @php($isOverdue = $expense->isOverdue())
                            <x-status-badge :tone="$isOverdue ? 'overdue' : $expense->status->value">
                                {{ $isOverdue ? __('Po splatnosti') : $expense->status->label() }}
                            </x-status-badge>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                @if ($expense->attachment_path)
                                    <a href="{{ route('expenses.attachment', $expense) }}" target="_blank" class="row-action-brand">
                                        {{ __('Doklad') }}
                                    </a>
                                @endif
                                @if ($expense->status !== \App\Enums\ExpenseStatus::Paid)
                                    <button type="button" wire:click="markAsPaid({{ $expense->id }})" class="row-action-success">
                                        {{ __('Uhrazeno') }}
                                    </button>
                                @endif
                                <button
                                    type="button"
                                    wire:click="delete({{ $expense->id }})"
                                    wire:confirm="{{ __('Opravdu smazat tento náklad?') }}"
                                    class="row-action-danger"
                                >
                                    {{ __('Smazat') }}
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-16 text-center text-gray-500 dark:text-gray-400">
                            {{ __('Žádné náklady.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $this->expenses->links() }}
    </div>
</div>
