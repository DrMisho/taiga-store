<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

/**
 * Store-order state machine (BR-040, BR-041). This enum is the single source
 * of truth for the transition graph; nothing else may hard-code it.
 */
enum OrderStatus: string implements Displayable
{
    use HasOptions;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار التأكيد',
            self::Confirmed => 'مؤكد',
            self::Processing => 'قيد المعالجة',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغى',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Processing => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Label of the action that moves an order into this status.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Pending => 'إعادة للانتظار',
            self::Confirmed => 'تأكيد الطلب',
            self::Processing => 'بدء المعالجة',
            self::Completed => 'إنهاء الطلب',
            self::Cancelled => 'إلغاء الطلب',
        };
    }

    /**
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->nextStatuses(), true);
    }

    public function isFinal(): bool
    {
        return $this->nextStatuses() === [];
    }

    /**
     * Column on store_orders stamped when the order enters this status.
     */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Pending => null,
            self::Confirmed => 'confirmed_at',
            self::Processing => 'processing_at',
            self::Completed => 'completed_at',
            self::Cancelled => 'cancelled_at',
        };
    }
}
