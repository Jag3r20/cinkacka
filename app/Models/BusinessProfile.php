<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'ico', 'dic',
    'address_street', 'address_city', 'address_zip', 'address_country',
    'email', 'phone', 'website',
    'bank_account_number', 'bank_iban', 'bank_swift',
    'logo_path', 'default_due_days', 'default_currency', 'is_vat_payer',
])]
class BusinessProfile extends Model
{
    protected function casts(): array
    {
        return [
            'is_vat_payer' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
