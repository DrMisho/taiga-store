<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum TicketType: string implements Displayable
{
    use HasOptions;

    case Complaint = 'complaint';
    case Inquiry = 'inquiry';

    public function label(): string
    {
        return match ($this) {
            self::Complaint => 'شكوى',
            self::Inquiry => 'استفسار',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Complaint => 'warning',
            self::Inquiry => 'info',
        };
    }
}
