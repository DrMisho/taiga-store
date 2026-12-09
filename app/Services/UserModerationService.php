<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\AccessRevoker;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Account suspension by an administrator (docs/10-SECURITY.md).
 */
class UserModerationService
{
    public function __construct(
        private readonly StoreService $stores,
        private readonly AccessRevoker $access,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Suspend the account and cut off every existing way in: API tokens are
     * revoked and web sessions destroyed in the same transaction. A merchant's
     * store is suspended with the account so it stops being listed.
     */
    public function suspend(User $user, User $admin, ?string $reason = null): void
    {
        if ($user->isAdmin()) {
            throw BusinessException::forbidden('لا يمكن تعليق حساب مدير المنصة من لوحة التحكم.');
        }

        DB::transaction(function () use ($user, $admin, $reason): void {
            $user->status = UserStatus::Suspended;
            $user->save();

            $this->access->revoke($user);

            if ($user->store !== null) {
                $this->stores->suspend($user->store, $admin, 'تعليق حساب التاجر');
            }

            $this->audit->record($admin, 'user.suspended', $user, array_filter(['reason' => $reason]));
        });
    }

    /**
     * Restores sign-in only. A merchant's store stays suspended until an
     * administrator reactivates it explicitly.
     */
    public function reactivate(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin): void {
            $user->status = UserStatus::Active;
            $user->save();

            $this->audit->record($admin, 'user.reactivated', $user);
        });
    }
}
