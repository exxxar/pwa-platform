<?php

use App\Http\Controllers\Api\Mobile\V1\AuthController;
use App\Http\Controllers\Api\Mobile\V1\PartnerController;
use App\Http\Controllers\BasketController;
use App\Http\Controllers\ProductController;

use App\Http\Controllers\LocationController;

use App\Http\Controllers\Tenant\CollectionController;
use App\Http\Controllers\Tenant\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Fastoran Mini API
|--------------------------------------------------------------------------
| Include this file from routes/api.php. Existing business services are reused.
*/

Route::prefix('mobile/v1')
    ->middleware([\App\Http\Middleware\FastoranMiniTenant::class])
    ->group(function () {
        Route::post('/auth/initialize', [AuthController::class, 'initialize'])
            ->middleware('throttle:10,1');
        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1');

        // Public partner directory; records are scoped to the configured parent tenant.
        Route::get('/partners', [PartnerController::class, 'index']);
        Route::get('/partners/{id}', [PartnerController::class, 'show'])->whereNumber('id');

        Route::middleware(['auth:sanctum', \App\Http\Middleware\FastoranMiniTenantUser::class])
            ->group(function () {
                Route::get('/auth/me', [AuthController::class, 'me']);
                Route::post('/auth/register', [AuthController::class, 'register']);
                Route::post('/auth/logout', [AuthController::class, 'logout']);

                // Catalog — existing read methods from ProductController.
                Route::post('/catalog/categories', [ProductController::class, 'getCategories']);
                Route::post('/catalog/by-category', [ProductController::class, 'listByCategories']);
                Route::post('/catalog/more-by-category', [ProductController::class, 'loadMoreProductsByCategories']);
                Route::post('/catalog/product/{productId}', [ProductController::class, 'getProduct']);
                Route::get('/catalog/collections', [CollectionController::class, 'active']);
                Route::get('/catalog/collections/{id}', [CollectionController::class, 'show']);

                // Basket — delegates to existing BasketService.
                Route::get('/basket', [BasketController::class, 'index']);
                Route::post('/basket/items', [BasketController::class, 'addProduct']);
                Route::post('/basket/items/increment', [BasketController::class, 'incProductInBasket']);
                Route::post('/basket/items/decrement', [BasketController::class, 'decProductInBasket']);
                Route::post('/basket/collections/increment', [BasketController::class, 'incCollectionInBasket']);
                Route::post('/basket/collections/decrement', [BasketController::class, 'decCollectionInBasket']);
                Route::post('/basket/collections/remove', [BasketController::class, 'removeCollection']);
                Route::post('/basket/items/{id}/increment-by-id', [BasketController::class, 'incrementItem']);
                Route::post('/basket/items/{id}/decrement-by-id', [BasketController::class, 'decrementItem']);
                Route::delete('/basket/items/{id}', [BasketController::class, 'removeBasketItem']);
                Route::delete('/basket', [BasketController::class, 'clearBasket']);

                // Address book / profile addresses.
                Route::get('/profile/addresses', [LocationController::class, 'index']);
                Route::post('/profile/addresses', [LocationController::class, 'store']);
                Route::delete('/profile/addresses/{id}', [LocationController::class, 'destroy']);
                Route::post('/profile/addresses/{id}/default', [LocationController::class, 'setDefault']);

                // Customer order history and repeat/cancel actions.
                Route::post('/orders', [OrderController::class, 'getOrders']);
                Route::post('/orders/show', [OrderController::class, 'loadOrderById']);
                Route::post('/orders/repeat', [OrderController::class, 'repeatOrder']);
                Route::post('/orders/cancel', [OrderController::class, 'declineOrder']);

                // Delivery calculation uses the existing server-side algorithm.
                Route::post('/delivery/calculate', [ProductController::class, 'getDeliveryPriceNew']);

                // Checkout uses the existing BasketService checkout pipeline.
                Route::post('/checkout', [BasketController::class, 'checkout']);
            });
    });
