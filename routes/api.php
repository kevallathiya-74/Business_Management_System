<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ResourceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name', 'Aarambh Billing'),
        ]);
    })->name('health');

    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware(['auth.api'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])->name('auth.logout-all');

        Route::get('/branches', [ResourceController::class, 'branches'])
            ->middleware('permission:branches.view')
            ->name('branches.index');

        Route::get('/products', [ResourceController::class, 'products'])
            ->middleware('permission:products.view')
            ->name('products.index');

        Route::get('/customers', [ResourceController::class, 'customers'])
            ->middleware('permission:customers.view')
            ->name('customers.index');

        Route::get('/sales-invoices', [ResourceController::class, 'salesInvoices'])
            ->middleware('permission:sales.view')
            ->name('sales-invoices.index');
    });
});
