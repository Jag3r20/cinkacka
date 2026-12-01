<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'client_id', 'number', 'variable_symbol', 'status',
    'issue_date', 'due_date', 'paid_date',
    'currency', 'payment_method', 'note', 'footer_note',
    'subtotal', 'vat_total', 'total', 'fakturoid_id',
])]
class Invoice extends Model
{
    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'payment_method' => PaymentMethod::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_date' => 'date',
            'subtotal' => 'decimal:2',
            'vat_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    public function isOverdue(): bool
    {
        return $this->status === InvoiceStatus::Sent
            && $this->due_date->isPast();
    }

    public function recalculateTotals(): void
    {
        $items = $this->items;

        $subtotal = $items->sum(fn (InvoiceItem $item) => $item->lineSubtotal());
        $vatTotal = $items->sum(fn (InvoiceItem $item) => $item->lineVat());

        $this->subtotal = round($subtotal, 2);
        $this->vat_total = round($vatTotal, 2);
        $this->total = round($subtotal + $vatTotal, 2);
    }
}
