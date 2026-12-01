<?php

use App\Http\Controllers\ExpenseAttachmentController;
use App\Http\Controllers\InvoicePdfController;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('clients', fn () => view('clients.index'))->name('clients.index');
    Route::get('clients/create', fn () => view('clients.form'))->name('clients.create');
    Route::get('clients/{client}/edit', fn (Client $client) => view('clients.form', ['client' => $client]))->name('clients.edit');

    Route::get('invoices', fn () => view('invoices.index'))->name('invoices.index');
    Route::get('invoices/create', fn () => view('invoices.form'))->name('invoices.create');
    Route::get('invoices/{invoice}', fn (Invoice $invoice) => view('invoices.show', ['invoice' => $invoice]))->name('invoices.show');
    Route::get('invoices/{invoice}/edit', fn (Invoice $invoice) => view('invoices.form', ['invoice' => $invoice]))->name('invoices.edit');
    Route::get('invoices/{invoice}/pdf', [InvoicePdfController::class, 'show'])->name('invoices.pdf');

    Route::get('expenses', fn () => view('expenses.index'))->name('expenses.index');
    Route::get('expenses/create', fn () => view('expenses.form'))->name('expenses.create');
    Route::get('expenses/{expense}/edit', fn (Expense $expense) => view('expenses.form', ['expense' => $expense]))->name('expenses.edit');
    Route::get('expenses/{expense}/attachment', [ExpenseAttachmentController::class, 'show'])->name('expenses.attachment');

    Route::get('settings/business-profile', fn () => view('settings.business-profile'))->name('settings.business-profile');
});

require __DIR__.'/auth.php';
