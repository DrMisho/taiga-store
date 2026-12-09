<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;

class CartItemPolicy
{
    public function manage(User $user, CartItem $item): bool
    {
        return $user->getKey() === $item->buyer_id;
    }
}
