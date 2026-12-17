<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Marketplace identity
    |--------------------------------------------------------------------------
    |
    | Timestamps are always stored in UTC (app.timezone). The display timezone
    | is only applied when rendering dates in the Blade portals.
    |
    */

    'name' => env('APP_NAME', 'Taiga Store'),

    'currency' => env('MARKETPLACE_CURRENCY', 'SYP'),

    // Unified default USD -> SYP exchange rate (overridable in `settings` by a cronjob).
    'usd_to_syp_rate' => env('MARKETPLACE_USD_TO_SYP_RATE', '150.00'),

    'display_timezone' => env('MARKETPLACE_DISPLAY_TIMEZONE', 'Asia/Damascus'),

    // Official system launch date shown in the header countdown timer (in display_timezone).
    'launch_at' => env('MARKETPLACE_LAUNCH_AT', '2026-04-01 00:00:00'),

    /*
    |--------------------------------------------------------------------------
    | Monthly subscriptions toggle
    |--------------------------------------------------------------------------
    |
    | When false, the monthly subscription system is suspended: all active
    | stores operate for free with no expiry notices, and approving a store
    | application activates the store directly without cash confirmation.
    | All tables, models, services and views remain intact for re-enabling.
    |
    */

    'subscriptions_enabled' => filter_var(env('MARKETPLACE_SUBSCRIPTIONS_ENABLED', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Seed defaults
    |--------------------------------------------------------------------------
    |
    | Only read by the seeders. A plan price of 0 is a placeholder: the
    | application refuses to approve applications or accept renewals until an
    | administrator sets a real price.
    |
    */

    'initial_plan_price' => env('MARKETPLACE_INITIAL_PLAN_PRICE', '0'),

    'support_phone' => env('MARKETPLACE_SUPPORT_PHONE', ''),

    'admin' => [
        'name' => env('ADMIN_NAME', 'Super Admin'),
        'email' => env('ADMIN_EMAIL'),
        'phone' => env('ADMIN_PHONE', '0000000000'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Shared password of the DemoSeeder accounts (local environment only).
    'demo_password' => env('DEMO_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Business limits (docs/02-BUSINESS-RULES.md)
    |--------------------------------------------------------------------------
    */

    'limits' => [
        'cart_quantity' => 99,
        'cart_lines' => 30,
        'checkout_lines' => 30,
        'favorites' => 200,
        'product_tags' => 10,
        'product_gallery' => 6,
        'product_specifications' => 20,
        'active_banners_per_store' => 3,
        'home_banners' => 12,
        'home_products' => 12,
        'image_kilobytes' => 5120,
        'image_dimension' => 6000,
        'expiring_soon_days' => 7,
    ],

    'pagination' => [
        'api_default' => 20,
        'api_max' => 50,
        'api_max_page' => 500,
        'web' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Housekeeping
    |--------------------------------------------------------------------------
    */

    'idempotency_key_retention_days' => 30,

    // Dashboard aggregates are cached for this long; 0 disables the cache.
    'stats_cache_seconds' => (int) env('MARKETPLACE_STATS_CACHE_SECONDS', 60),

];
