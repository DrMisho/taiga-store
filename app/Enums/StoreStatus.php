<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

/**
 * Administrative state only. Subscription validity is time-based and lives in
 * stores.subscription_ends_at; the two are deliberately independent.
 */
enum StoreStatus: string implements Displayable
{
    use HasOptions;

    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'نشط',
            self::Suspended => 'معلّق',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'danger',
        };
    }
}
