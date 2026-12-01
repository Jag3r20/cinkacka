<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class InvoicePdfController extends Controller
{
    public function show(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['items', 'client', 'user.businessProfile']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'profile' => $invoice->user->businessProfile,
        ]);

        return $pdf->stream("faktura-{$invoice->number}.pdf");
    }
}
