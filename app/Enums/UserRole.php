<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum UserRole: string implements Displayable
{
    use HasOptions;

    case SuperAdmin = 'super_admin';
    case Merchant = 'merchant';
    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'مدير المنصة',
            self::Merchant => 'تاجر',
            self::Buyer => 'مشتري',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Merchant => 'info',
            self::Buyer => 'neutral',
        };
    }
}
