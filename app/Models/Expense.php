<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'supplier_name', 'supplier_ico', 'supplier_dic', 'number', 'category',
    'status', 'issue_date', 'due_date', 'paid_date', 'currency',
    'amount_without_vat', 'vat_amount', 'total', 'note', 'attachment_path',
])]
class Expense extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ExpenseStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_date' => 'date',
            'amount_without_vat' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === ExpenseStatus::Unpaid
            && $this->due_date
            && $this->due_date->isPast();
    }
}
