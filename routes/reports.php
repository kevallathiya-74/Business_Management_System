<?php

use App\Http\Controllers\GstReportController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');

    Route::get('reports/gst', [GstReportController::class, 'index'])
        ->middleware('permission:reports.view|gst.view')
        ->name('reports.gst');

    Route::get('reports/gst/export/{format}', [GstReportController::class, 'export'])
        ->middleware('permission:reports.view|gst.view|reports.export')
        ->name('reports.gst.export');

    Route::get('gst/reports', [GstReportController::class, 'index'])
        ->middleware('permission:reports.view|gst.view')
        ->name('gst.reports.index');

    Route::get('gst/reports/export/{format}', [GstReportController::class, 'export'])
        ->middleware('permission:reports.view|gst.view|reports.export')
        ->name('gst.reports.export');

    Route::get('reports/{report}/export/{format}', [ReportController::class, 'export'])
        ->middleware('permission:reports.view|reports.export')
        ->name('reports.export');

    Route::get('reports/{report}', [ReportController::class, 'show'])
        ->middleware('permission:reports.view')
        ->name('reports.show');
});
