<?php

namespace App\Http\Resources;

use App\Models\PromotionBanner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A banner always leads to its own product inside the app; there are no
 * external links (BR-051).
 *
 * @mixin PromotionBanner
 */
class BannerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'image_url' => $this->image_url,
            'product' => ProductResource::make($this->product),
        ];
    }
}
