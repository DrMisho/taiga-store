<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum ProductCurrency: string implements Displayable
{
    use HasOptions;

    case Syp = 'SYP';
    case Usd = 'USD';

    public function label(): string
    {
        return match ($this) {
            self::Syp => 'ليرة سورية',
            self::Usd => 'دولار أمريكي',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Syp => 'ل.س',
            self::Usd => '$',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Syp => 'neutral',
            self::Usd => 'info',
        };
    }
}
