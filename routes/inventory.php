<?php

use App\Http\Controllers\Inventory\StockAdjustmentController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Inventory\StockTransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->prefix('inventory')->group(function (): void {
    // Stock overview & reports
    Route::get('stocks', [StockController::class, 'index'])
        ->middleware('permission:stocks.view')
        ->name('stocks.index');
    Route::get('stocks/low-stock', [StockController::class, 'lowStock'])
        ->middleware('permission:stocks.view')
        ->name('stocks.low-stock');
    Route::get('stocks/out-of-stock', [StockController::class, 'outOfStock'])
        ->middleware('permission:stocks.view')
        ->name('stocks.out-of-stock');
    Route::get('stocks/valuation', [StockController::class, 'valuation'])
        ->middleware('permission:stocks.view')
        ->name('stocks.valuation');

    // Immutable stock movements ledger
    Route::get('movements', [StockController::class, 'movements'])
        ->middleware('permission:stocks.view')
        ->name('stock-movements.index');

    // Stock adjustments
    Route::get('adjustments', [StockAdjustmentController::class, 'index'])
        ->middleware('permission:stocks.view')
        ->name('stock-adjustments.index');
    Route::get('adjustments/create', [StockAdjustmentController::class, 'create'])
        ->middleware('permission:stocks.adjust')
        ->name('stock-adjustments.create');
    Route::post('adjustments', [StockAdjustmentController::class, 'store'])
        ->middleware('permission:stocks.adjust')
        ->name('stock-adjustments.store');
    Route::get('adjustments/{stock_adjustment}', [StockAdjustmentController::class, 'show'])
        ->middleware('permission:stocks.view')
        ->name('stock-adjustments.show');
    Route::post('adjustments/{stock_adjustment}/confirm', [StockAdjustmentController::class, 'confirm'])
        ->middleware('permission:stocks.adjust')
        ->name('stock-adjustments.confirm');

    // Stock transfers
    Route::get('transfers', [StockTransferController::class, 'index'])
        ->middleware('permission:stocks.view')
        ->name('stock-transfers.index');
    Route::get('transfers/create', [StockTransferController::class, 'create'])
        ->middleware('permission:stocks.transfer')
        ->name('stock-transfers.create');
    Route::post('transfers', [StockTransferController::class, 'store'])
        ->middleware('permission:stocks.transfer')
        ->name('stock-transfers.store');
    Route::get('transfers/{stock_transfer}', [StockTransferController::class, 'show'])
        ->middleware('permission:stocks.view')
        ->name('stock-transfers.show');
    Route::post('transfers/{stock_transfer}/dispatch', [StockTransferController::class, 'dispatch'])
        ->middleware('permission:stocks.transfer')
        ->name('stock-transfers.dispatch');
    Route::post('transfers/{stock_transfer}/receive', [StockTransferController::class, 'receive'])
        ->middleware('permission:stocks.transfer')
        ->name('stock-transfers.receive');
    Route::post('transfers/{stock_transfer}/cancel', [StockTransferController::class, 'cancel'])
        ->middleware('permission:stocks.transfer')
        ->name('stock-transfers.cancel');
});
