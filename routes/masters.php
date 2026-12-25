<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\GstRateController;
use App\Http\Controllers\HsnCodeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function (): void {
    $registerMasterRoutes = static function (string $uri, string $controller, string $parameter, string $permissionPrefix, bool $withShow = false): void {
        Route::get($uri, [$controller, 'index'])
            ->middleware("permission:{$permissionPrefix}.view")
            ->name("{$uri}.index");

        Route::get("{$uri}/create", [$controller, 'create'])
            ->middleware("permission:{$permissionPrefix}.create")
            ->name("{$uri}.create");

        Route::post($uri, [$controller, 'store'])
            ->middleware("permission:{$permissionPrefix}.create")
            ->name("{$uri}.store");

        if ($withShow) {
            Route::get("{$uri}/{{$parameter}}", [$controller, 'show'])
                ->middleware("permission:{$permissionPrefix}.view")
                ->name("{$uri}.show");
        }

        Route::get("{$uri}/{{$parameter}}/edit", [$controller, 'edit'])
            ->middleware("permission:{$permissionPrefix}.edit")
            ->name("{$uri}.edit");

        Route::put("{$uri}/{{$parameter}}", [$controller, 'update'])
            ->middleware("permission:{$permissionPrefix}.edit")
            ->name("{$uri}.update");

        Route::patch("{$uri}/{{$parameter}}", [$controller, 'update'])
            ->middleware("permission:{$permissionPrefix}.edit");

        Route::delete("{$uri}/{{$parameter}}", [$controller, 'destroy'])
            ->middleware("permission:{$permissionPrefix}.delete")
            ->name("{$uri}.destroy");
    };

    Route::get('products/barcode-preview', [ProductController::class, 'barcodePreview'])
        ->middleware('permission:products.create|products.edit')
        ->name('products.barcode-preview');

    Route::match(['get', 'post'], 'products/labels', [ProductController::class, 'labels'])
        ->middleware('permission:products.view')
        ->name('products.labels');

    $registerMasterRoutes('products', ProductController::class, 'product', 'products', true);
    $registerMasterRoutes('categories', CategoryController::class, 'category', 'categories', true);
    $registerMasterRoutes('units', UnitController::class, 'unit', 'units', false);
    $registerMasterRoutes('hsn-codes', HsnCodeController::class, 'hsn_code', 'hsn_codes', false);
    $registerMasterRoutes('gst-rates', GstRateController::class, 'gst_rate', 'gst_rates', false);
    $registerMasterRoutes('customers', CustomerController::class, 'customer', 'customers', true);
    $registerMasterRoutes('suppliers', SupplierController::class, 'supplier', 'suppliers', true);
});
