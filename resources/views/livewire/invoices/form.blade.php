<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Services\InvoiceNumberGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;

new class extends Component
{
    public ?Invoice $invoice = null;

    public ?int $client_id = null;
    public string $issue_date = '';
    public string $due_date = '';
    public string $variable_symbol = '';
    public string $currency = 'CZK';
    public string $payment_method = 'bank_transfer';
    public string $note = '';
    public string $footer_note = '';
    public array $items = [];

    public function mount(?Invoice $invoice = null): void
    {
        $profile = Auth::user()->businessProfile;

        if (! $profile) {
            session()->flash('status', __('Nejprve vyplňte údaje o své firmě.'));
            $this->redirect(route('settings.business-profile'), navigate: true);

            return;
        }

        if ($invoice && $invoice->exists) {
            $this->authorize('update', $invoice);

            $this->invoice = $invoice;
            $this->client_id = $invoice->client_id;
            $this->issue_date = $invoice->issue_date->toDateString();
            $this->due_date = $invoice->due_date->toDateString();
            $this->variable_symbol = (string) $invoice->variable_symbol;
            $this->currency = $invoice->currency;
            $this->payment_method = $invoice->payment_method?->value ?? 'bank_transfer';
            $this->note = (string) $invoice->note;
            $this->footer_note = (string) $invoice->footer_note;
            $this->items = $invoice->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit' => (string) $item->unit,
                'unit_price' => (string) $item->unit_price,
                'vat_rate' => (string) $item->vat_rate,
            ])->values()->all();
        } else {
            $this->issue_date = now()->toDateString();
            $this->due_date = now()->addDays($profile->default_due_days)->toDateString();
            $this->currency = $profile->default_currency;
            $this->items = [$this->emptyItem($profile->is_vat_payer)];
        }
    }

    private function emptyItem(bool $isVatPayer = false): array
    {
        return [
            'description' => '',
            'quantity' => '1',
            'unit' => 'ks',
            'unit_price' => '0',
            'vat_rate' => $isVatPayer ? '21' : '0',
        ];
    }

    public function addItem(): void
    {
        $this->items[] = $this->emptyItem(Auth::user()->businessProfile?->is_vat_payer ?? false);
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    #[Computed]
    public function totals(): array
    {
        $subtotal = 0.0;
        $vat = 0.0;

        foreach ($this->items as $item) {
            $lineSubtotal = round((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0), 2);
            $subtotal += $lineSubtotal;
            $vat += round($lineSubtotal * ((float) ($item['vat_rate'] ?? 0) / 100), 2);
        }

        return [
            'subtotal' => round($subtotal, 2),
            'vat' => round($vat, 2),
            'total' => round($subtotal + $vat, 2),
        ];
    }

    #[Computed]
    public function clients()
    {
        return Auth::user()->clients()->orderBy('name')->get();
    }

    public function save(): void
    {
        $data = $this->validate([
            'client_id' => [
                'required',
                Rule::exists('clients', 'id')->where('user_id', Auth::id()),
            ],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'variable_symbol' => ['nullable', 'string', 'max:50'],
            'currency' => ['required', 'string', 'size:3'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:2000'],
            'footer_note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric'],
            'items.*.vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $invoice = DB::transaction(function () use ($data) {
            $itemsData = $data['items'];
            unset($data['items']);

            if ($this->invoice) {
                $this->authorize('update', $this->invoice);
                $invoice = $this->invoice;
                $invoice->update($data);
                $invoice->items()->delete();
            } else {
                $number = app(InvoiceNumberGenerator::class)->next(
                    Auth::user(),
                    Carbon::parse($data['issue_date'])->year
                );

                $invoice = Auth::user()->invoices()->create([
                    ...$data,
                    'number' => $number,
                    'status' => InvoiceStatus::Draft,
                ]);
            }

            foreach ($itemsData as $index => $item) {
                $invoice->items()->create([...$item, 'position' => $index]);
            }

            $invoice->load('items');
            $invoice->recalculateTotals();
            $invoice->save();

            return $invoice;
        });

        $this->redirect(route('invoices.show', $invoice), navigate: true);
    }
}; ?>

<form wire:submit="save" class="space-y-8">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="sm:col-span-2">
            <x-input-label for="client_id" :value="__('Klient')" />
            <select wire:model="client_id" id="client_id" required class="field mt-1.5 w-full">
                <option value="">{{ __('— vyberte klienta —') }}</option>
                @foreach ($this->clients as $client)
                    <option value="{{ $client->id }}">{{ $client->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('client_id')" class="mt-2" />
            @if ($this->clients->isEmpty())
                <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Nemáte žádné klienty.') }}
                    <a href="{{ route('clients.create') }}" wire:navigate class="link">{{ __('Vytvořit klienta') }}</a>
                </p>
            @endif
        </div>

        <div>
            <x-input-label for="variable_symbol" :value="__('Variabilní symbol')" />
            <x-text-input wire:model="variable_symbol" id="variable_symbol" class="block mt-1.5 w-full" type="text" />
        </div>

        <div>
            <x-input-label for="issue_date" :value="__('Datum vystavení')" />
            <x-text-input wire:model="issue_date" id="issue_date" class="block mt-1.5 w-full" type="date" required />
            <x-input-error :messages="$errors->get('issue_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="due_date" :value="__('Datum splatnosti')" />
            <x-text-input wire:model="due_date" id="due_date" class="block mt-1.5 w-full" type="date" required />
            <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="currency" :value="__('Měna')" />
            <x-text-input wire:model="currency" id="currency" class="block mt-1.5 w-full" type="text" maxlength="3" required />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="payment_method" :value="__('Způsob platby')" />
            <select wire:model="payment_method" id="payment_method" class="field mt-1.5 w-full">
                @foreach (\App\Enums\PaymentMethod::cases() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <div class="mb-3 flex items-center justify-between">
            <h3 class="section-title">{{ __('Položky') }}</h3>
            <button type="button" wire:click="addItem" class="link text-sm">
                {{ __('+ Přidat položku') }}
            </button>
        </div>

        <div class="-mx-6 overflow-x-auto sm:-mx-8">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Popis') }}</th>
                        <th class="w-20">{{ __('Množ.') }}</th>
                        <th class="w-20">{{ __('MJ') }}</th>
                        <th class="w-28">{{ __('Cena/MJ') }}</th>
                        <th class="w-24">{{ __('DPH %') }}</th>
                        <th class="w-28 text-right">{{ __('Celkem') }}</th>
                        <th class="w-8"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $index => $item)
                        <tr wire:key="item-{{ $index }}">
                            <td>
                                <input type="text" wire:model="items.{{ $index }}.description" class="field py-2 text-sm">
                                <x-input-error :messages="$errors->get('items.'.$index.'.description')" class="mt-1" />
                            </td>
                            <td>
                                <input type="number" step="0.01" wire:model="items.{{ $index }}.quantity" class="field py-2 text-sm">
                            </td>
                            <td>
                                <input type="text" wire:model="items.{{ $index }}.unit" class="field py-2 text-sm">
                            </td>
                            <td>
                                <input type="number" step="0.01" wire:model="items.{{ $index }}.unit_price" class="field py-2 text-sm">
                            </td>
                            <td>
                                <input type="number" step="0.01" wire:model="items.{{ $index }}.vat_rate" class="field py-2 text-sm">
                            </td>
                            <td class="num strong whitespace-nowrap">
                                @php
                                    $lineSubtotal = round((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0), 2);
                                    $lineTotal = round($lineSubtotal + ($lineSubtotal * ((float) ($item['vat_rate'] ?? 0) / 100)), 2);
                                @endphp
                                {{ number_format($lineTotal, 2, ',', ' ') }}
                            </td>
                            <td class="text-right">
                                @if (count($items) > 1)
                                    <button type="button" wire:click="removeItem({{ $index }})" class="row-action-danger px-2 py-1 text-sm" aria-label="{{ __('Odebrat položku') }}">
                                        &times;
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-input-error :messages="$errors->get('items')" class="mt-2" />
    </div>

    <div class="flex justify-end">
        <dl class="card-dark w-full max-w-xs space-y-2 p-6 text-sm">
            <div class="relative flex justify-between">
                <dt class="text-brand-200">{{ __('Základ') }}</dt>
                <dd class="tabular-nums text-white">{{ number_format($this->totals['subtotal'], 2, ',', ' ') }} {{ $currency }}</dd>
            </div>
            <div class="relative flex justify-between">
                <dt class="text-brand-200">{{ __('DPH') }}</dt>
                <dd class="tabular-nums text-white">{{ number_format($this->totals['vat'], 2, ',', ' ') }} {{ $currency }}</dd>
            </div>
            <div class="relative mt-2 flex items-end justify-between border-t border-white/15 pt-4">
                <dt class="text-[11px] font-semibold uppercase tracking-eyebrow text-brand-200">{{ __('Celkem') }}</dt>
                <dd class="font-display text-2xl font-semibold tracking-tight tabular-nums text-white">{{ number_format($this->totals['total'], 2, ',', ' ') }} {{ $currency }}</dd>
            </div>
        </dl>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <x-input-label for="note" :value="__('Poznámka na faktuře')" />
            <textarea wire:model="note" id="note" rows="2" class="field mt-1.5 w-full"></textarea>
        </div>
        <div>
            <x-input-label for="footer_note" :value="__('Patička (např. nejsem plátce DPH)')" />
            <textarea wire:model="footer_note" id="footer_note" rows="2" class="field mt-1.5 w-full"></textarea>
        </div>
    </div>

    <div class="flex items-center gap-5 border-t border-gray-100 pt-6 dark:border-night-line">
        <x-primary-button>{{ __('Uložit') }}</x-primary-button>
        <a href="{{ route('invoices.index') }}" wire:navigate class="link-muted">
            {{ __('Zpět na seznam') }}
        </a>
    </div>
</form>
