<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact decimal arithmetic for DECIMAL(12,2) amounts.
 *
 * Amounts travel as strings ("12000.00") and are computed as integer minor
 * units, so no binary float ever touches a price.
 *
 * A price entered by a user must fit DECIMAL(12,2). Derived amounts (line
 * totals, order totals, report sums) may be larger; up to 15 integer digits
 * are accepted, which still fits a 64-bit integer with room to spare.
 */
final class Money
{
    /** A storable price: DECIMAL(12,2). */
    private const PRICE_PATTERN = '/^\d{1,10}(?:\.\d{1,2})?$/';

    /** Any amount this class can compute with. */
    private const AMOUNT_PATTERN = '/^\d{1,15}(?:\.\d{1,2})?$/';

    /**
     * Whether the value is acceptable as a price coming from user input.
     */
    public static function isValid(mixed $amount): bool
    {
        return (is_string($amount) || is_int($amount))
            && preg_match(self::PRICE_PATTERN, trim((string) $amount)) === 1;
    }

    public static function toMinor(string|int $amount): int
    {
        $amount = trim((string) $amount);

        if (preg_match(self::AMOUNT_PATTERN, $amount) !== 1) {
            throw new InvalidArgumentException("Invalid monetary amount [{$amount}].");
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function fromMinor(int $minor): string
    {
        if ($minor < 0) {
            throw new InvalidArgumentException('Monetary amounts cannot be negative.');
        }

        return sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }

    /**
     * Canonical two-decimal representation: "12000" becomes "12000.00".
     */
    public static function normalize(string|int $amount): string
    {
        return self::fromMinor(self::toMinor($amount));
    }

    public static function multiply(string|int $amount, int $quantity): string
    {
        return self::fromMinor(self::toMinor($amount) * $quantity);
    }

    /**
     * Exact decimal conversion (e.g. USD * exchange rate -> SYP), rounded half-up
     * to two decimal places without using floating-point arithmetic.
     */
    public static function convert(string|int $amount, string|int $rate): string
    {
        $amountMinor = self::toMinor($amount);
        $rateMinor = self::toMinor($rate);

        if ($rateMinor === 0 || $amountMinor === 0) {
            return '0.00';
        }

        if ($amountMinor > intdiv(PHP_INT_MAX - 50, $rateMinor)) {
            throw new InvalidArgumentException("Converted monetary amount overflows [{$amount} * {$rate}].");
        }

        return self::fromMinor(intdiv($amountMinor * $rateMinor + 50, 100));
    }

    /**
     * Whether converting `$amount` by `$rate` produces a positive storable DECIMAL(12,2) price.
     */
    public static function canConvertToPrice(string|int $amount, string|int $rate): bool
    {
        try {
            $converted = self::convert($amount, $rate);
        } catch (InvalidArgumentException) {
            return false;
        }

        return self::isValid($converted) && self::isPositive($converted);
    }

    /**
     * @param  iterable<string|int>  $amounts
     */
    public static function sum(iterable $amounts): string
    {
        $total = 0;

        foreach ($amounts as $amount) {
            $total += self::toMinor($amount);
        }

        return self::fromMinor($total);
    }

    public static function equals(string|int $first, string|int $second): bool
    {
        return self::toMinor($first) === self::toMinor($second);
    }

    public static function isPositive(string|int $amount): bool
    {
        return self::toMinor($amount) > 0;
    }

    /**
     * Human readable amount for the portals, e.g. "12,500 SYP".
     */
    public static function format(string|int|null $amount, ?string $currency = null): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        [$whole, $fraction] = explode('.', self::normalize($amount));
        $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);

        return trim(($fraction === '00' ? $grouped : "{$grouped}.{$fraction}").' '.$currency);
    }
}
