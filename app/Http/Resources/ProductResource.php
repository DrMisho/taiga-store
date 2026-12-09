<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Settings;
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
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'short_description' => $this->short_description,
            'description' => $this->whenHas('description'),
            // Prices are strings by contract; never floats.
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'effective_price' => $this->effective_price,
            'currency' => app(Settings::class)->currency(),
            'main_image_url' => $this->main_image_url,
            'gallery_urls' => $this->whenLoaded('images', fn () => $this->images->map(fn (ProductImage $image) => $image->url)),
            'specifications' => $this->whenHas('specifications', fn () => $this->specifications ?? []),
            'category' => TaxonomyResource::make($this->whenLoaded('category')),
            'tags' => TaxonomyResource::collection($this->whenLoaded('tags')),
            'store' => StoreResource::make($this->whenLoaded('store')),
            'is_available' => $this->isPurchasable(),
            'created_at' => $this->created_at,
        ];
    }
}
