<?php

namespace App\Policies;

use App\Models\CheckoutGroup;
use App\Models\User;

class CheckoutGroupPolicy
{
    public function view(User $user, CheckoutGroup $group): bool
    {
        return $user->getKey() === $group->buyer_id;
    }
}
