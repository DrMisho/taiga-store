<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\StoreOrder;
use App\Models\User;

/**
 * Who may read a store order: its buyer, the merchant whose store received
 * it, or an administrator. Status changes are decided by
 * OrderTransitionService, which applies the same ownership rule.
 */
class StoreOrderPolicy
{
    public function view(User $user, StoreOrder $order): bool
    {
        return match ($user->role) {
            UserRole::SuperAdmin => true,
            UserRole::Merchant => $user->store?->getKey() === $order->store_id,
            UserRole::Buyer => $user->getKey() === $order->buyer_id,
        };
    }
}
