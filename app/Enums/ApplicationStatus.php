<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Enums\Contracts\Displayable;

enum ApplicationStatus: string implements Displayable
{
    use HasOptions;

    case PendingReview = 'pending_review';
    case ApprovedAwaitingPayment = 'approved_awaiting_payment';
    case Rejected = 'rejected';
    case Activated = 'activated';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'قيد المراجعة',
            self::ApprovedAwaitingPayment => 'بانتظار دفع الاشتراك نقدًا',
            self::Rejected => 'مرفوض',
            self::Activated => 'تم تفعيل المتجر',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PendingReview => 'warning',
            self::ApprovedAwaitingPayment => 'info',
            self::Rejected => 'danger',
            self::Activated => 'success',
        };
    }

    /**
     * A merchant may hold only one application that is not rejected.
     * Mirrored by the generated column store_applications.open_merchant_id.
     */
    public function blocksNewApplication(): bool
    {
        return $this !== self::Rejected;
    }

    public function canBeRejected(): bool
    {
        return in_array($this, [self::PendingReview, self::ApprovedAwaitingPayment], true);
    }
}
