<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Human-facing order codes such as "SO-000201" derived from the primary key.
 *
 * Deriving the code (instead of storing it) removes a second write and a unique
 * index from the hottest tables, and a code lookup becomes a primary-key lookup.
 */
trait HasDisplayCode
{
    abstract public static function codePrefix(): string;

    public static function idFromCode(?string $code): ?int
    {
        $pattern = '/^\s*(?:'.preg_quote(static::codePrefix(), '/').'\s*-?\s*)?0*(\d{1,18})\s*$/i';

        return preg_match($pattern, (string) $code, $matches) === 1 ? (int) $matches[1] : null;
    }

    /**
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(
            fn (): string => static::codePrefix().'-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT),
        );
    }
}
