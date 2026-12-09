<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum ProductType: string implements Displayable
{
    use HasOptions;

    case Physical = 'physical';
    case Digital = 'digital';

    public function label(): string
    {
        return match ($this) {
            self::Physical => 'فيزيائي',
            self::Digital => 'رقمي',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Physical => 'neutral',
            self::Digital => 'info',
        };
    }
}
