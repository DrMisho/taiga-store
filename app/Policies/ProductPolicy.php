<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * A merchant may only touch products of their own store (BOLA guard).
 * Whether the store is currently allowed to publish is a separate business
 * rule enforced by ProductService.
 */
class ProductPolicy
{
    public function manage(User $user, Product $product): bool
    {
        return $user->isMerchant() && $user->store?->getKey() === $product->store_id;
    }
}
