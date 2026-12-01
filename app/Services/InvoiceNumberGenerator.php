<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvoiceNumberGenerator
{
    /**
     * Generate the next invoice number for the given user and year,
     * in the form "{year}{4-digit sequence}", e.g. "20260001".
     *
     * Locks existing rows for the year to avoid duplicate numbers
     * when two invoices are created concurrently.
     */
    public function next(User $user, int $year): string
    {
        return DB::transaction(function () use ($user, $year) {
            $prefix = (string) $year;

            // Only numbers matching our own exact "{year}" + 4 digits pattern
            // count toward the sequence — other formats (e.g. imported from
            // another system) happen to share the year prefix but aren't ours.
            $lastSequence = Invoice::query()
                ->where('user_id', $user->id)
                ->where('number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->get(['number'])
                ->map(function (Invoice $invoice) use ($prefix) {
                    if (! preg_match('/^'.preg_quote($prefix, '/').'(\d{4})$/', $invoice->number, $matches)) {
                        return null;
                    }

                    return (int) $matches[1];
                })
                ->filter(fn (?int $sequence) => $sequence !== null)
                ->max();

            $nextSequence = ($lastSequence ?? 0) + 1;

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
