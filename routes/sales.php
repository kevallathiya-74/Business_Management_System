<?php

use App\Http\Controllers\Sales\SalesCreditNoteController;
use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Http\Controllers\Sales\SalesReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function (): void {
    // Sales Invoices
    Route::get('sales-invoices', [SalesInvoiceController::class, 'index'])
        ->middleware('permission:sales.view')
        ->name('sales-invoices.index');
    Route::get('sales-invoices/create', [SalesInvoiceController::class, 'create'])
        ->middleware('permission:sales.create')
        ->name('sales-invoices.create');
    Route::get('sales-invoices/barcode-lookup', [SalesInvoiceController::class, 'lookupByBarcode'])
        ->middleware(['permission:sales.create|sales.edit', 'throttle:60,1'])
        ->name('sales-invoices.barcode-lookup');
    Route::post('sales-invoices', [SalesInvoiceController::class, 'store'])
        ->middleware('permission:sales.create')
        ->name('sales-invoices.store');
    Route::get('sales-invoices/{sales_invoice}', [SalesInvoiceController::class, 'show'])
        ->middleware('permission:sales.view')
        ->name('sales-invoices.show');
    Route::get('sales-invoices/{sales_invoice}/edit', [SalesInvoiceController::class, 'edit'])
        ->middleware('permission:sales.edit')
        ->name('sales-invoices.edit');
    Route::put('sales-invoices/{sales_invoice}', [SalesInvoiceController::class, 'update'])
        ->middleware('permission:sales.edit')
        ->name('sales-invoices.update');
    Route::post('sales-invoices/{sales_invoice}/confirm', [SalesInvoiceController::class, 'confirm'])
        ->middleware('permission:sales.create|sales.edit')
        ->name('sales-invoices.confirm');
    Route::post('sales-invoices/{sales_invoice}/cancel', [SalesInvoiceController::class, 'cancel'])
        ->middleware('permission:sales.edit|sales.delete')
        ->name('sales-invoices.cancel');
    Route::delete('sales-invoices/{sales_invoice}', [SalesInvoiceController::class, 'destroy'])
        ->middleware('permission:sales.delete')
        ->name('sales-invoices.destroy');
    Route::get('sales-invoices/{sales_invoice}/print', [SalesInvoiceController::class, 'print'])
        ->middleware('permission:sales.view')
        ->name('sales-invoices.print');
    Route::get('sales-invoices/{sales_invoice}/pdf', [SalesInvoiceController::class, 'pdf'])
        ->middleware('permission:sales.view')
        ->name('sales-invoices.pdf');

    // Sales Returns
    Route::get('sales-returns', [SalesReturnController::class, 'index'])
        ->middleware('permission:sales.view|sales.return')
        ->name('sales-returns.index');
    Route::get('sales-returns/create', [SalesReturnController::class, 'create'])
        ->middleware('permission:sales.return')
        ->name('sales-returns.create');
    Route::post('sales-returns', [SalesReturnController::class, 'store'])
        ->middleware('permission:sales.return')
        ->name('sales-returns.store');
    Route::get('sales-returns/{sales_return}', [SalesReturnController::class, 'show'])
        ->middleware('permission:sales.view|sales.return')
        ->name('sales-returns.show');
    Route::post('sales-returns/{sales_return}/confirm', [SalesReturnController::class, 'confirm'])
        ->middleware('permission:sales.return')
        ->name('sales-returns.confirm');

    // Sales Credit Notes
    Route::get('sales-credit-notes', [SalesCreditNoteController::class, 'index'])
        ->middleware('permission:sales.view|sales.return')
        ->name('sales-credit-notes.index');
    Route::get('sales-credit-notes/{sales_credit_note}', [SalesCreditNoteController::class, 'show'])
        ->middleware('permission:sales.view|sales.return')
        ->name('sales-credit-notes.show');
    Route::get('sales-credit-notes/{sales_credit_note}/print', [SalesCreditNoteController::class, 'print'])
        ->middleware('permission:sales.view|sales.return')
        ->name('sales-credit-notes.print');
    Route::get('sales-credit-notes/{sales_credit_note}/pdf', [SalesCreditNoteController::class, 'pdf'])
        ->middleware('permission:sales.view|sales.return')
        ->name('sales-credit-notes.pdf');
});
