<?php

namespace App\Services;

use App\Enums\ProductCurrency;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Unified USD -> SYP exchange rate for all stores in the marketplace.
 *
 * Stored in the `settings` table so a scheduled job (cronjob) can update it
 * via `updateUsdToSypRate()` and immediately refresh the indexed SYP prices
 * (`products.effective_price`) for all USD-priced products in one SQL statement.
 */
class ExchangeRateService
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * Current platform-wide USD -> SYP rate (default 150.00 SYP per 1 USD).
     */
    public function usdToSypRate(): string
    {
        return $this->settings->usdToSypRate();
    }

    /**
     * Convert a USD amount to SYP using the current unified exchange rate.
     */
    public function usdToSyp(string|int $usdAmount, ?string $rate = null): string
    {
        return Money::convert($usdAmount, $rate ?? $this->usdToSypRate());
    }

    /**
     * Convert a product's price to SYP according to its currency.
     */
    public function toSyp(string|int $amount, ProductCurrency $currency, ?string $rate = null): string
    {
        return $currency === ProductCurrency::Usd
            ? $this->usdToSyp($amount, $rate)
            : Money::normalize($amount);
    }

    /**
     * Update the unified USD -> SYP exchange rate (intended for a scheduled cronjob)
     * and synchronize `products.effective_price` for all USD-priced products so
     * index-backed SQL price sorting stays accurate.
     */
    public function updateUsdToSypRate(string|int $rate): string
    {
        if (! Money::isValid($rate) || ! Money::isPositive($rate)) {
            throw new InvalidArgumentException('Exchange rate must be a positive decimal amount.');
        }

        $normalized = Money::normalize($rate);

        DB::transaction(function () use ($normalized): void {
            $this->settings->set(Settings::USD_TO_SYP_RATE, $normalized);

            $this->syncUsdProductPrices($normalized);
        });

        return $normalized;
    }

    /**
     * Recalculate the stored SYP `effective_price` column for all USD products.
     */
    public function syncUsdProductPrices(?string $rate = null): int
    {
        $normalized = Money::normalize($rate ?? $this->usdToSypRate());

        return DB::update(
            'UPDATE products SET effective_price = ROUND(price * CAST(? AS DECIMAL(12, 2)), 2) WHERE currency = ?',
            [$normalized, ProductCurrency::Usd->value],
        );
    }
}
