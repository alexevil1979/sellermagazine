<?php

use App\Http\Controllers\Api\V1\CatalogApiController;
use App\Http\Controllers\Api\V1\FKWalletWebhookController;
use App\Http\Controllers\Api\V1\OrderStatusController;
use App\Http\Controllers\Api\V1\PaymentGatewayWebhookController;
use App\Http\Controllers\Api\V1\TelegramMiniAppController;
use App\Http\Controllers\Api\V1\TelegramWebhookController;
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
    Route::match(['get', 'post'], '/webhooks/payments/{gateway}', [PaymentGatewayWebhookController::class, 'handle'])
        ->where('gateway', '[a-z0-9_-]{2,48}')
        ->middleware('throttle:webhook')
        ->name('api.v1.webhooks.payments');
    Route::post('/webhooks/telegram', [TelegramWebhookController::class, 'handle'])
        ->middleware('throttle:telegram-webhook')
        ->name('api.v1.webhooks.telegram');

    Route::prefix('tg')
        ->middleware(['telegram.webapp', 'throttle:telegram-api'])
        ->group(function () {
            Route::get('/bootstrap', [TelegramMiniAppController::class, 'bootstrap'])->name('api.v1.tg.bootstrap');
            Route::post('/locale', [TelegramMiniAppController::class, 'setLocale'])->name('api.v1.tg.locale');
            Route::get('/catalog', [TelegramMiniAppController::class, 'catalog'])->name('api.v1.tg.catalog');
            Route::get('/products/{id}', [TelegramMiniAppController::class, 'showProduct'])->whereNumber('id')->name('api.v1.tg.products.show');

            Route::get('/cart', [TelegramMiniAppController::class, 'getCart'])->name('api.v1.tg.cart');
            Route::post('/cart/items', [TelegramMiniAppController::class, 'addCartItem'])->name('api.v1.tg.cart.add');
            Route::patch('/cart/items/{productId}', [TelegramMiniAppController::class, 'updateCartItem'])->whereNumber('productId')->name('api.v1.tg.cart.update');
            Route::delete('/cart/items/{productId}', [TelegramMiniAppController::class, 'removeCartItem'])->whereNumber('productId')->name('api.v1.tg.cart.remove');

            Route::post('/checkout', [TelegramMiniAppController::class, 'checkout'])->name('api.v1.tg.checkout');

            Route::get('/orders', [TelegramMiniAppController::class, 'listOrders'])->name('api.v1.tg.orders');
            Route::post('/orders/lookup', [TelegramMiniAppController::class, 'lookupOrder'])->name('api.v1.tg.orders.lookup');
            Route::get('/orders/{orderNumber}', [TelegramMiniAppController::class, 'showOrder'])->name('api.v1.tg.orders.show');
            Route::post('/orders/{orderNumber}/pay', [TelegramMiniAppController::class, 'payOrder'])->name('api.v1.tg.orders.pay');
            Route::post('/orders/{orderNumber}/reveal-codes', [TelegramMiniAppController::class, 'revealOrderCodes'])->name('api.v1.tg.orders.reveal');

            Route::get('/help', [TelegramMiniAppController::class, 'help'])->name('api.v1.tg.help');
            Route::get('/tickets', [TelegramMiniAppController::class, 'listTickets'])->name('api.v1.tg.tickets');
            Route::post('/tickets', [TelegramMiniAppController::class, 'createTicket'])->name('api.v1.tg.tickets.create');
        });
});
