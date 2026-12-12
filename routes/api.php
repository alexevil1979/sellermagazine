<?php

use App\Http\Controllers\Api\V1\CatalogApiController;
use App\Http\Controllers\Api\V1\FKWalletWebhookController;
use App\Http\Controllers\Api\V1\OrderStatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/catalog', [CatalogApiController::class, 'index'])->name('api.v1.catalog');
    Route::get('/products/{slug}', [CatalogApiController::class, 'show'])->name('api.v1.products.show');
    Route::get('/orders/{orderNumber}/status', [OrderStatusController::class, 'show'])
        ->middleware('throttle:order-lookup')
        ->name('api.v1.orders.status');
    Route::post('/webhooks/fkwallet', [FKWalletWebhookController::class, 'handle'])
        ->middleware('throttle:webhook')
        ->name('api.v1.webhooks.fkwallet');
});
