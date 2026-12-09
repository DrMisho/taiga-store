<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum SubscriptionRequestStatus: string implements Displayable
{
    use HasOptions;

    case AwaitingCash = 'awaiting_cash';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingCash => 'بانتظار القبض النقدي',
            self::Confirmed => 'تم تأكيد القبض',
            self::Rejected => 'مرفوض',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::AwaitingCash => 'warning',
            self::Confirmed => 'success',
            self::Rejected => 'danger',
        };
    }
}
