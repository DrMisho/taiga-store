<?php

namespace Database\Factories;

use App\Enums\ProductCurrency;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active physical product, visible when its store and category are.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'store_id' => Store::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Slug::unique($title, 'product'),
            'type' => ProductType::Physical,
            'short_description' => fake()->sentence(8),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(10, 900).'000.00',
            'currency' => ProductCurrency::Syp,
            'main_image_path' => 'placeholders/product.png',
            'status' => ProductStatus::Active,
        ];
    }

    public function priced(string $price, ProductCurrency $currency = ProductCurrency::Syp): static
    {
        return $this->state(['price' => $price, 'currency' => $currency]);
    }

    public function usd(string $price = '100.00'): static
    {
        return $this->priced($price, ProductCurrency::Usd);
    }

    public function digital(): static
    {
        return $this->state(['type' => ProductType::Digital]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => ProductStatus::Inactive]);
    }
}
