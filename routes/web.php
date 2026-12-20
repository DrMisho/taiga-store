<?php

use App\Enums\Portal;
use App\Enums\TaxonomyType;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Merchant;
use App\Http\Controllers\Storefront;
use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\Auth\PasswordResetController;
use App\Http\Controllers\Web\Auth\RegisterController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\SupportTicketController;
use App\Http\Controllers\Web\TaxonomyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Buyer storefront (/)
|--------------------------------------------------------------------------
|
| Public marketplace catalogue, stores, and authenticated buyer shopping
| flows (cart, COD checkout, orders, favorites, account & support tickets).
|
*/

Route::name('storefront.')->group(function (): void {
    Route::get('/', [Storefront\StorefrontController::class, 'home'])->name('home');
    Route::get('/products', [Storefront\StorefrontController::class, 'products'])->name('products.index');
    Route::get('/products/{product}', [Storefront\StorefrontController::class, 'product'])->whereNumber('product')->name('products.show');
    Route::get('/stores', [Storefront\StorefrontController::class, 'stores'])->name('stores.index');
    Route::get('/stores/{store}', [Storefront\StorefrontController::class, 'store'])->whereNumber('store')->name('stores.show');

    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [Storefront\BuyerAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [Storefront\BuyerAuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
        Route::get('/register', [Storefront\BuyerAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [Storefront\BuyerAuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
    });

    Route::post('/logout', [Storefront\BuyerAuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'active', 'role:buyer'])->group(function (): void {
        Route::get('/cart', [Storefront\BuyerCartController::class, 'index'])->name('cart.index');
        Route::post('/cart/items', [Storefront\BuyerCartController::class, 'store'])->name('cart.store');
        Route::patch('/cart/items/{cartItem}', [Storefront\BuyerCartController::class, 'update'])->whereNumber('cartItem')->name('cart.update');
        Route::delete('/cart/items/{cartItem}', [Storefront\BuyerCartController::class, 'destroy'])->whereNumber('cartItem')->name('cart.destroy');

        Route::get('/checkout', [Storefront\BuyerCheckoutController::class, 'create'])->name('checkout.create');
        Route::post('/checkout', [Storefront\BuyerCheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
        Route::get('/checkout/success/{checkoutGroup}', [Storefront\BuyerCheckoutController::class, 'success'])->whereNumber('checkoutGroup')->name('checkout.success');

        Route::get('/orders', [Storefront\BuyerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{storeOrder}', [Storefront\BuyerOrderController::class, 'show'])->whereNumber('storeOrder')->name('orders.show');
        Route::post('/orders/{storeOrder}/cancel', [Storefront\BuyerOrderController::class, 'cancel'])->whereNumber('storeOrder')->name('orders.cancel');

        Route::get('/favorites', [Storefront\BuyerFavoriteController::class, 'index'])->name('favorites.index');
        Route::post('/favorites/{product}/toggle', [Storefront\BuyerFavoriteController::class, 'toggle'])->whereNumber('product')->name('favorites.toggle');

        Route::get('/account', [Storefront\BuyerAccountController::class, 'index'])->name('account.index');
        Route::put('/account/profile', [Storefront\BuyerAccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('/account/password', [Storefront\BuyerAccountController::class, 'updatePassword'])->name('account.password');
        Route::get('/account/tickets', [Storefront\BuyerAccountController::class, 'tickets'])->name('account.tickets');
        Route::post('/account/tickets', [Storefront\BuyerAccountController::class, 'storeTicket'])->middleware('throttle:support')->name('account.tickets.store');
        Route::get('/account/tickets/{ticket}', [Storefront\BuyerAccountController::class, 'showTicket'])->whereNumber('ticket')->name('account.tickets.show');
        Route::post('/account/tickets/{ticket}/messages', [Storefront\BuyerAccountController::class, 'replyTicket'])->middleware('throttle:support')->name('account.tickets.reply');
    });
});

/*
|--------------------------------------------------------------------------
| Blade portals: /admin and /merchant
|--------------------------------------------------------------------------
*/

$taxonomyTypes = array_column(TaxonomyType::cases(), 'value');

/*
 * Screens that are identical in both portals: sign-in, password reset,
 * "my account", store orders and support tickets. Each portal only admits
 * accounts of its own role.
 */
foreach (Portal::cases() as $portal) {
    Route::prefix($portal->value)->name($portal->value.'.')->group(function () use ($portal): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('login', [LoginController::class, 'create'])->name('login');
            Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

            Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
            Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');

            Route::middleware('throttle:password-reset')->group(function (): void {
                Route::post('forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
                Route::post('reset-password', [PasswordResetController::class, 'update'])->name('password.update');
            });
        });

        // Signing out must stay possible for a suspended account.
        Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

        Route::middleware(['auth', 'active', 'role:'.$portal->role()->value])->group(function (): void {
            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

            Route::get('tickets', [SupportTicketController::class, 'index'])->name('tickets.index');
        });
    });
}

/*
|--------------------------------------------------------------------------
| Merchant portal
|--------------------------------------------------------------------------
*/

Route::prefix('merchant')->name('merchant.')->group(function () use ($taxonomyTypes): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('register', [RegisterController::class, 'create'])->name('register');
        Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');
    });

    Route::middleware(['auth', 'active', 'role:merchant'])->group(function () use ($taxonomyTypes): void {
        // Available before the store exists: the application and support.
        Route::get('application', [Merchant\ApplicationController::class, 'show'])->name('application.show');
        Route::post('application', [Merchant\ApplicationController::class, 'store'])
            ->middleware(['throttle:application', 'throttle:uploads'])
            ->name('application.store');

        Route::get('tickets/create', [SupportTicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [SupportTicketController::class, 'store'])->middleware('throttle:support')->name('tickets.store');
        Route::get('tickets/{ticket}', [SupportTicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{ticket}/messages', [SupportTicketController::class, 'reply'])->middleware('throttle:support')->name('tickets.reply');

        Route::middleware('store')->group(function () use ($taxonomyTypes): void {
            Route::get('/', Merchant\DashboardController::class)->name('dashboard');

            Route::get('store', [Merchant\StoreController::class, 'edit'])->name('store.edit');
            Route::put('store', [Merchant\StoreController::class, 'update'])->middleware('throttle:uploads')->name('store.update');

            Route::resource('products', Merchant\ProductController::class)
                ->except('show')
                ->middlewareFor(['store', 'update'], 'throttle:uploads');

            Route::get('taxonomies/{type}', [TaxonomyController::class, 'index'])->whereIn('type', $taxonomyTypes)->name('taxonomies.index');
            Route::post('taxonomies/{type}', [TaxonomyController::class, 'store'])
                ->whereIn('type', $taxonomyTypes)
                ->middleware('throttle:taxonomy')
                ->name('taxonomies.store');

            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/transition', [OrderController::class, 'transition'])->name('orders.transition');

            Route::get('banners', [Merchant\BannerController::class, 'index'])->name('banners.index');
            Route::post('banners', [Merchant\BannerController::class, 'store'])->middleware('throttle:uploads')->name('banners.store');
            Route::put('banners/{banner}', [Merchant\BannerController::class, 'update'])->name('banners.update');
            Route::delete('banners/{banner}', [Merchant\BannerController::class, 'destroy'])->name('banners.destroy');

            Route::middleware('subscriptions')->group(function (): void {
                Route::get('subscription', [Merchant\SubscriptionController::class, 'index'])->name('subscription.index');
                Route::post('subscription/renew', [Merchant\SubscriptionController::class, 'renew'])->name('subscription.renew');
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Administration portal
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:super_admin'])->group(function () use ($taxonomyTypes): void {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
    Route::get('applications/{application}', [Admin\ApplicationController::class, 'show'])->name('applications.show');
    Route::post('applications/{application}/approve', [Admin\ApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('applications/{application}/reject', [Admin\ApplicationController::class, 'reject'])->name('applications.reject');

    Route::get('stores', [Admin\StoreController::class, 'index'])->name('stores.index');
    Route::get('stores/{store}', [Admin\StoreController::class, 'show'])->name('stores.show');
    Route::post('stores/{store}/suspend', [Admin\StoreController::class, 'suspend'])->name('stores.suspend');
    Route::post('stores/{store}/reactivate', [Admin\StoreController::class, 'reactivate'])->name('stores.reactivate');

    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
    Route::post('users/{user}/reactivate', [Admin\UserController::class, 'reactivate'])->name('users.reactivate');

    Route::middleware('subscriptions')->group(function (): void {
        Route::get('subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('subscriptions/expiring', [Admin\SubscriptionController::class, 'expiring'])->name('subscriptions.expiring');
        Route::put('subscriptions/plan', [Admin\SubscriptionController::class, 'updatePlan'])->name('subscriptions.plan');
        Route::post('subscriptions/{subscriptionRequest}/confirm', [Admin\SubscriptionController::class, 'confirm'])->name('subscriptions.confirm');
        Route::post('subscriptions/{subscriptionRequest}/reject', [Admin\SubscriptionController::class, 'reject'])->name('subscriptions.reject');
    });

    Route::prefix('taxonomies/{type}')->whereIn('type', $taxonomyTypes)->name('taxonomies.')->group(function (): void {
        Route::get('/', [TaxonomyController::class, 'index'])->name('index');
        Route::post('/', [TaxonomyController::class, 'store'])->name('store');
        Route::put('{taxonomy}', [TaxonomyController::class, 'update'])->whereNumber('taxonomy')->name('update');
        Route::post('{taxonomy}/toggle', [TaxonomyController::class, 'toggle'])->whereNumber('taxonomy')->name('toggle');
    });

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/transition', [OrderController::class, 'transition'])->name('orders.transition');

    Route::get('banners', [Admin\BannerController::class, 'index'])->name('banners.index');
    Route::post('banners/{banner}/disable', [Admin\BannerController::class, 'disable'])->name('banners.disable');
    Route::post('banners/{banner}/allow', [Admin\BannerController::class, 'allow'])->name('banners.allow');

    Route::get('tickets/{ticket}', [SupportTicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('tickets.reply');
    Route::put('tickets/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('tickets.status');

    Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
});
