<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\PromotionBanner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromotionBanner>
 */
class PromotionBannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            // A banner always belongs to the store that owns its product.
            'store_id' => fn (array $attributes) => Product::query()->findOrFail($attributes['product_id'])->store_id,
            'image_path' => 'placeholders/banner.png',
            'is_active' => true,
            'disabled_by_admin' => false,
        ];
    }

    public function forProduct(Product $product): static
    {
        return $this->state(['product_id' => $product->getKey(), 'store_id' => $product->store_id]);
    }
}
