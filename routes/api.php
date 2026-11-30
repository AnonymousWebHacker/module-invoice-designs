<?php

use Illuminate\Support\Facades\Route;
use Modules\InvoiceDesigns\Http\Controllers\InvoiceDesignController;

Route::prefix('api/v1/super-admin/invoice-designs')
    ->middleware(['api', 'auth:sanctum', 'super-admin', 'not-managed'])
    ->controller(InvoiceDesignController::class)
    ->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/default', 'setDefault');
        Route::post('/preview', 'preview');
        Route::delete('/{name}', 'destroy');
    });

Route::get('modules/invoice-designs/pdf.worker.js', static fn () => response()->file(
    dirname(__DIR__).'/dist/pdf.worker.min.js',
    ['Content-Type' => 'application/javascript', 'Cache-Control' => 'no-cache'],
));
