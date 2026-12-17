<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value platform settings, cached as one entry and memoised per request.
 * Bound as a scoped singleton so the memo never outlives a request.
 */
class Settings
{
    public const SUPPORT_PHONE = 'platform_support_phone';

    public const MARKETPLACE_NAME = 'marketplace_name';

    public const CURRENCY = 'currency';

    public const USD_TO_SYP_RATE = 'usd_to_syp_rate';

    private const CACHE_KEY = 'settings.all';

    /** @var array<string, string|null>|null */
    private ?array $loaded = null;

    public function get(string $key, ?string $default = null): ?string
    {
        $this->loaded ??= Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::query()->pluck('value', 'key')->all(),
        );

        return $this->loaded[$key] ?? $default;
    }

    public function set(string $key, ?string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function supportPhone(): string
    {
        return (string) $this->get(self::SUPPORT_PHONE, config('marketplace.support_phone'));
    }

    public function marketplaceName(): string
    {
        return (string) $this->get(self::MARKETPLACE_NAME, config('marketplace.name'));
    }

    public function currency(): string
    {
        return (string) $this->get(self::CURRENCY, config('marketplace.currency'));
    }

    /**
     * Unified USD -> SYP exchange rate shared across all stores (default 150.00).
     */
    public function usdToSypRate(): string
    {
        $raw = $this->get(self::USD_TO_SYP_RATE);
        $candidate = filled($raw) ? (string) $raw : (string) config('marketplace.usd_to_syp_rate', '150.00');

        if (! Money::isValid($candidate) || ! Money::isPositive($candidate)) {
            return '150.00';
        }

        return Money::normalize($candidate);
    }
}
