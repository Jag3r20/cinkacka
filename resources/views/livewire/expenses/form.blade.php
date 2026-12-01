<?php

use App\Enums\ExpenseStatus;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public ?Expense $expense = null;

    public string $supplier_name = '';
    public string $supplier_ico = '';
    public string $supplier_dic = '';
    public string $number = '';
    public string $category = '';
    public string $issue_date = '';
    public string $due_date = '';
    public string $currency = 'CZK';
    public string $amount_without_vat = '0';
    public string $vat_rate = '0';
    public string $note = '';

    public $attachment = null;
    public bool $removeAttachment = false;

    public function mount(?Expense $expense = null): void
    {
        if ($expense && $expense->exists) {
            $this->authorize('update', $expense);

            $this->expense = $expense;
            $this->supplier_name = $expense->supplier_name;
            $this->supplier_ico = (string) $expense->supplier_ico;
            $this->supplier_dic = (string) $expense->supplier_dic;
            $this->number = (string) $expense->number;
            $this->category = (string) $expense->category;
            $this->issue_date = $expense->issue_date->toDateString();
            $this->due_date = $expense->due_date?->toDateString() ?? '';
            $this->currency = $expense->currency;
            $this->amount_without_vat = (string) $expense->amount_without_vat;
            $this->note = (string) $expense->note;

            $base = (float) $expense->amount_without_vat;
            $this->vat_rate = $base > 0
                ? (string) round(((float) $expense->vat_amount / $base) * 100, 2)
                : '0';
        } else {
            $this->issue_date = now()->toDateString();
        }
    }

    #[Computed]
    public function totals(): array
    {
        $base = round((float) $this->amount_without_vat, 2);
        $vat = round($base * ((float) $this->vat_rate / 100), 2);

        return [
            'base' => $base,
            'vat' => $vat,
            'total' => round($base + $vat, 2),
        ];
    }

    public function save(): void
    {
        $data = $this->validate([
            'supplier_name' => ['required', 'string', 'max:255'],
            'supplier_ico' => ['nullable', 'string', 'max:50'],
            'supplier_dic' => ['nullable', 'string', 'max:50'],
            'number' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'size:3'],
            'amount_without_vat' => ['required', 'numeric'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $base = round((float) $data['amount_without_vat'], 2);
        $vat = round($base * ((float) $data['vat_rate'] / 100), 2);

        $values = [
            'supplier_name' => $data['supplier_name'],
            'supplier_ico' => $data['supplier_ico'],
            'supplier_dic' => $data['supplier_dic'],
            'number' => $data['number'],
            'category' => $data['category'],
            'issue_date' => $data['issue_date'],
            'due_date' => $data['due_date'] ?: null,
            'currency' => $data['currency'],
            'amount_without_vat' => $base,
            'vat_amount' => $vat,
            'total' => round($base + $vat, 2),
            'note' => $data['note'],
        ];

        if ($this->removeAttachment && $this->expense?->attachment_path) {
            Storage::disk('local')->delete($this->expense->attachment_path);
            $values['attachment_path'] = null;
        }

        if ($this->attachment) {
            if ($this->expense?->attachment_path) {
                Storage::disk('local')->delete($this->expense->attachment_path);
            }

            $values['attachment_path'] = $this->attachment->store('expenses/'.Auth::id(), 'local');
        }

        if ($this->expense) {
            $this->expense->update($values);
        } else {
            $values['status'] = ExpenseStatus::Unpaid;
            Auth::user()->expenses()->create($values);
        }

        $this->redirect(route('expenses.index'), navigate: true);
    }
}; ?>

<form wire:submit="save" class="space-y-6" enctype="multipart/form-data">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <x-input-label for="supplier_name" :value="__('Dodavatel')" />
            <x-text-input wire:model="supplier_name" id="supplier_name" class="block mt-1 w-full" type="text" required autofocus />
            <x-input-error :messages="$errors->get('supplier_name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="supplier_ico" :value="__('IČO')" />
            <x-text-input wire:model="supplier_ico" id="supplier_ico" class="block mt-1 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="supplier_dic" :value="__('DIČ')" />
            <x-text-input wire:model="supplier_dic" id="supplier_dic" class="block mt-1 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="number" :value="__('Číslo dokladu')" />
            <x-text-input wire:model="number" id="number" class="block mt-1 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="category" :value="__('Kategorie')" />
            <x-text-input wire:model="category" id="category" class="block mt-1 w-full" type="text" placeholder="např. Marketing, Software, Materiál" />
        </div>

        <div>
            <x-input-label for="issue_date" :value="__('Datum vystavení')" />
            <x-text-input wire:model="issue_date" id="issue_date" class="block mt-1 w-full" type="date" required />
            <x-input-error :messages="$errors->get('issue_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="due_date" :value="__('Datum splatnosti')" />
            <x-text-input wire:model="due_date" id="due_date" class="block mt-1 w-full" type="date" />
        </div>

        <div class="sm:col-span-2 grid grid-cols-3 gap-4 border-t dark:border-gray-700 pt-4">
            <div>
                <x-input-label for="amount_without_vat" :value="__('Základ daně')" />
                <input type="number" step="0.01" wire:model.live="amount_without_vat" id="amount_without_vat"
                    class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                <x-input-error :messages="$errors->get('amount_without_vat')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="vat_rate" :value="__('DPH %')" />
                <input type="number" step="0.01" wire:model.live="vat_rate" id="vat_rate"
                    class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <x-input-label :value="__('Měna')" />
                <x-text-input wire:model="currency" class="block mt-1 w-full" type="text" maxlength="3" />
            </div>
        </div>

        <div class="sm:col-span-2 flex justify-end">
            <dl class="w-full max-w-xs space-y-1 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">{{ __('DPH') }}</dt>
                    <dd class="text-gray-900 dark:text-gray-100">{{ number_format($this->totals['vat'], 2, ',', ' ') }} {{ $currency }}</dd>
                </div>
                <div class="flex justify-between font-semibold text-base border-t dark:border-gray-700 pt-1">
                    <dt>{{ __('Celkem') }}</dt>
                    <dd>{{ number_format($this->totals['total'], 2, ',', ' ') }} {{ $currency }}</dd>
                </div>
            </dl>
        </div>

        <div class="sm:col-span-2 border-t dark:border-gray-700 pt-4">
            <x-input-label for="attachment" :value="__('Doklad (PDF/obrázek)')" />

            @if ($expense?->attachment_path && ! $removeAttachment)
                <div class="flex items-center gap-3 mt-1 text-sm">
                    <a href="{{ route('expenses.attachment', $expense) }}" target="_blank" class="text-indigo-600 hover:underline">
                        {{ __('Stávající doklad') }}
                    </a>
                    <button type="button" wire:click="$set('removeAttachment', true)" class="text-red-600 hover:underline">
                        {{ __('Odebrat') }}
                    </button>
                </div>
            @else
                <input type="file" wire:model="attachment" id="attachment" accept=".pdf,.jpg,.jpeg,.png"
                    class="block mt-1 w-full text-sm text-gray-600 dark:text-gray-400">
                <div wire:loading wire:target="attachment" class="text-sm text-gray-500 mt-1">{{ __('Nahrávám...') }}</div>
            @endif
            <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="note" :value="__('Poznámka')" />
            <textarea wire:model="note" id="note" rows="2"
                class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
        </div>
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ __('Uložit') }}</x-primary-button>
        <a href="{{ route('expenses.index') }}" wire:navigate class="text-sm text-gray-600 dark:text-gray-400 hover:underline">
            {{ __('Zpět na seznam') }}
        </a>
    </div>
</form>
