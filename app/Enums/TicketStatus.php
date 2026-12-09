<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum TicketStatus: string implements Displayable
{
    use HasOptions;

    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'مفتوحة',
            self::Closed => 'مغلقة',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Closed => 'neutral',
        };
    }
}
