<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['description', 'quantity', 'unit', 'unit_price', 'vat_rate', 'position'])]
class InvoiceItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'vat_rate' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function lineSubtotal(): float
    {
        return round((float) $this->quantity * (float) $this->unit_price, 2);
    }

    public function lineVat(): float
    {
        return round($this->lineSubtotal() * ((float) $this->vat_rate / 100), 2);
    }

    public function lineTotal(): float
    {
        return round($this->lineSubtotal() + $this->lineVat(), 2);
    }
}
