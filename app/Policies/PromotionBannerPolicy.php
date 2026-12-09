<?php

namespace App\Policies;

use App\Models\PromotionBanner;
use App\Models\User;

class PromotionBannerPolicy
{
    public function manage(User $user, PromotionBanner $banner): bool
    {
        return $user->isMerchant() && $user->store?->getKey() === $banner->store_id;
    }
}
