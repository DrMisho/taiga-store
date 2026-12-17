<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One resource for product cards and product details: detail-only fields
 * appear when the query selected or eager-loaded them.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attributes = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'short_description' => $this->short_description,
            'description' => $this->whenHas('description'),
            // Prices are strings by contract and always exposed to buyers in SYP.
            'price' => $this->effective_price,
            'effective_price' => $this->effective_price,
            'currency' => app(Settings::class)->currency(),
            'main_image_url' => $this->main_image_url,
            'gallery_urls' => $this->whenLoaded('images', fn () => $this->images->map(fn (ProductImage $image) => $image->url)),
            'specifications' => $this->whenHas('specifications', fn () => $this->specifications ?? []),
            'category' => TaxonomyResource::make($this->whenLoaded('category')),
            'tags' => TaxonomyResource::collection($this->whenLoaded('tags')),
            'store' => StoreResource::make($this->whenLoaded('store')),
            'is_available' => $this->isPurchasable(),
            'is_favorite' => (bool) ($attributes['is_favorite'] ?? false),
            'favorited_at' => $this->whenHas('favorited_at', fn () => $attributes['favorited_at'] instanceof DateTimeInterface
                ? $attributes['favorited_at']
                : CarbonImmutable::parse((string) $attributes['favorited_at'])),
            'created_at' => $this->created_at,
        ];
    }
}
