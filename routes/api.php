<?php

use App\Enums\TaxonomyType;
use App\Enums\UserRole;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\MarketplaceController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Buyer mobile API — /api/v1 (docs/07-MOBILE-API.md)
|--------------------------------------------------------------------------
|
| Stateless: Sanctum bearer tokens only, no cookies and no CSRF surface.
| Nothing here can modify a store, a product or a merchant-side order.
|
*/

Route::name('api.')->middleware('throttle:api')->group(function (): void {

    // ---- Authentication (public) ----
    Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function (): void {
        Route::post('register', 'register')->middleware('throttle:register')->name('register');
        Route::post('login', 'login')->middleware('throttle:login')->name('login');
        Route::post('forgot-password', 'forgotPassword')->middleware('throttle:password-reset')->name('forgot-password');
        Route::post('reset-password', 'resetPassword')->middleware('throttle:password-reset')->name('reset-password');
    });

    // ---- Public marketplace ----
    Route::controller(MarketplaceController::class)->group(function (): void {
        Route::get('settings/public', 'settings')->name('settings');
        Route::get('governorates', 'governorates')->name('governorates');
        Route::get('home', 'home')->name('home');
        Route::get('banners', 'banners')->name('banners');
        Route::get('stores', 'stores')->name('stores.index');
        Route::get('stores/{store}', 'store')->whereNumber('store')->name('stores.show');
        Route::get('stores/{store}/products', 'storeProducts')->whereNumber('store')->name('stores.products');
        Route::get('products', 'products')->name('products.index');
        Route::get('products/{product}', 'product')->whereNumber('product')->name('products.show');
        // GET /categories and GET /tags
        Route::get('{type}', 'taxonomies')->whereIn('type', array_column(TaxonomyType::cases(), 'value'))->name('taxonomies');
    });

    // ---- Buyer only ----
    Route::middleware(['auth:sanctum', 'active', 'role:'.UserRole::Buyer->value])->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::controller(ProfileController::class)->name('me.')->group(function (): void {
            Route::get('me', 'show')->name('show');
            Route::patch('me', 'update')->name('update');
            Route::patch('me/password', 'updatePassword')->name('password');
        });

        Route::controller(CartController::class)->name('cart.')->group(function (): void {
            Route::get('cart', 'index')->name('index');
            Route::post('cart/items', 'store')->name('items.store');
            Route::patch('cart/items/{cartItem}', 'update')->whereNumber('cartItem')->name('items.update');
            Route::delete('cart/items/{cartItem}', 'destroy')->whereNumber('cartItem')->name('items.destroy');
        });

        Route::controller(FavoriteController::class)->name('favorites.')->group(function (): void {
            Route::get('favorites', 'index')->name('index');
            Route::post('favorites', 'store')->name('store');
            Route::delete('favorites/{product}', 'destroy')->whereNumber('product')->name('destroy');
        });

        Route::controller(OrderController::class)->group(function (): void {
            Route::post('checkouts', 'checkout')->middleware('throttle:checkout')->name('checkouts.store');
            Route::get('orders', 'index')->name('orders.index');
            Route::get('orders/{checkoutGroup}', 'show')->whereNumber('checkoutGroup')->name('orders.show');
            Route::get('store-orders/{storeOrder}', 'showStoreOrder')->whereNumber('storeOrder')->name('store-orders.show');
            Route::post('store-orders/{storeOrder}/cancel', 'cancelStoreOrder')->whereNumber('storeOrder')->name('store-orders.cancel');
        });

        Route::controller(SupportTicketController::class)->name('support-tickets.')->group(function (): void {
            Route::get('support-tickets', 'index')->name('index');
            Route::post('support-tickets', 'store')->middleware('throttle:support')->name('store');
            Route::get('support-tickets/{supportTicket}', 'show')->whereNumber('supportTicket')->name('show');
            Route::post('support-tickets/{supportTicket}/messages', 'reply')->middleware('throttle:support')->name('messages.store');
        });
    });
});
