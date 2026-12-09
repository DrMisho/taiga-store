<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum SubscriptionRequestType: string implements Displayable
{
    use HasOptions;

    case Initial = 'initial';
    case Renewal = 'renewal';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'اشتراك أول',
            self::Renewal => 'تجديد',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Initial => 'info',
            self::Renewal => 'neutral',
        };
    }
}
