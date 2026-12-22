<?php

use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\Purchase\PurchaseInvoiceController;
use App\Http\Controllers\Purchase\PurchaseReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function (): void {
    // Purchase Invoices
    Route::get('purchase-invoices', [PurchaseInvoiceController::class, 'index'])
        ->middleware('permission:purchases.view')
        ->name('purchase-invoices.index');
    Route::get('purchase-invoices/create', [PurchaseInvoiceController::class, 'create'])
        ->middleware('permission:purchases.create')
        ->name('purchase-invoices.create');
    Route::post('purchase-invoices', [PurchaseInvoiceController::class, 'store'])
        ->middleware('permission:purchases.create')
        ->name('purchase-invoices.store');
    Route::get('purchase-invoices/{purchase_invoice}', [PurchaseInvoiceController::class, 'show'])
        ->middleware('permission:purchases.view')
        ->name('purchase-invoices.show');
    Route::get('purchase-invoices/{purchase_invoice}/edit', [PurchaseInvoiceController::class, 'edit'])
        ->middleware('permission:purchases.edit')
        ->name('purchase-invoices.edit');
    Route::put('purchase-invoices/{purchase_invoice}', [PurchaseInvoiceController::class, 'update'])
        ->middleware('permission:purchases.edit')
        ->name('purchase-invoices.update');
    Route::post('purchase-invoices/{purchase_invoice}/confirm', [PurchaseInvoiceController::class, 'confirm'])
        ->middleware('permission:purchases.edit')
        ->name('purchase-invoices.confirm');
    Route::post('purchase-invoices/{purchase_invoice}/cancel', [PurchaseInvoiceController::class, 'cancel'])
        ->middleware('permission:purchases.edit')
        ->name('purchase-invoices.cancel');
    Route::get('purchase-invoices/{purchase_invoice}/print', [PurchaseInvoiceController::class, 'print'])
        ->middleware('permission:purchases.view')
        ->name('purchase-invoices.print');
    Route::delete('purchase-invoices/{purchase_invoice}', [PurchaseInvoiceController::class, 'destroy'])
        ->middleware('permission:purchases.delete')
        ->name('purchase-invoices.destroy');

    // Purchase Returns
    Route::get('purchase-returns', [PurchaseReturnController::class, 'index'])
        ->middleware('permission:purchases.view')
        ->name('purchase-returns.index');
    Route::get('purchase-returns/create', [PurchaseReturnController::class, 'create'])
        ->middleware('permission:purchases.return')
        ->name('purchase-returns.create');
    Route::post('purchase-returns', [PurchaseReturnController::class, 'store'])
        ->middleware('permission:purchases.return')
        ->name('purchase-returns.store');
    Route::get('purchase-returns/{purchase_return}', [PurchaseReturnController::class, 'show'])
        ->middleware('permission:purchases.view')
        ->name('purchase-returns.show');
    Route::post('purchase-returns/{purchase_return}/confirm', [PurchaseReturnController::class, 'confirm'])
        ->middleware('permission:purchases.return')
        ->name('purchase-returns.confirm');
    Route::delete('purchase-returns/{purchase_return}', [PurchaseReturnController::class, 'destroy'])
        ->middleware('permission:purchases.delete')
        ->name('purchase-returns.destroy');

    // Expense Categories
    Route::get('expense-categories', [ExpenseCategoryController::class, 'index'])
        ->middleware('permission:expenses.view')
        ->name('expense-categories.index');
    Route::get('expense-categories/create', [ExpenseCategoryController::class, 'create'])
        ->middleware('permission:expenses.create')
        ->name('expense-categories.create');
    Route::post('expense-categories', [ExpenseCategoryController::class, 'store'])
        ->middleware('permission:expenses.create')
        ->name('expense-categories.store');
    Route::get('expense-categories/{expense_category}/edit', [ExpenseCategoryController::class, 'edit'])
        ->middleware('permission:expenses.edit')
        ->name('expense-categories.edit');
    Route::put('expense-categories/{expense_category}', [ExpenseCategoryController::class, 'update'])
        ->middleware('permission:expenses.edit')
        ->name('expense-categories.update');
    Route::delete('expense-categories/{expense_category}', [ExpenseCategoryController::class, 'destroy'])
        ->middleware('permission:expenses.delete')
        ->name('expense-categories.destroy');

    // Expenses
    Route::get('expenses', [ExpenseController::class, 'index'])
        ->middleware('permission:expenses.view')
        ->name('expenses.index');
    Route::get('expenses/create', [ExpenseController::class, 'create'])
        ->middleware('permission:expenses.create')
        ->name('expenses.create');
    Route::post('expenses', [ExpenseController::class, 'store'])
        ->middleware('permission:expenses.create')
        ->name('expenses.store');
    Route::get('expenses/{expense}', [ExpenseController::class, 'show'])
        ->middleware('permission:expenses.view')
        ->name('expenses.show');
    Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])
        ->middleware('permission:expenses.edit')
        ->name('expenses.edit');
    Route::put('expenses/{expense}', [ExpenseController::class, 'update'])
        ->middleware('permission:expenses.edit')
        ->name('expenses.update');
    Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])
        ->middleware('permission:expenses.delete')
        ->name('expenses.destroy');
    Route::get('expenses/{expense}/document', [ExpenseController::class, 'download'])
        ->middleware('permission:expenses.view')
        ->name('expenses.document');
});
