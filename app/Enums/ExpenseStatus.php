<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Neuhrazeno',
            self::Paid => 'Uhrazeno',
            self::Cancelled => 'Zrušeno',
        };
    }
}
