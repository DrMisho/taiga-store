<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\CheckoutGroup;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\CheckoutService;
use Database\Factories\PlaceholderImage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

/**
 * Small builders shared by the feature tests, so each test states only what
 * is special about its scenario.
 */
trait BuildsMarketplace
{
    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function buyer(): User
    {
        return User::factory()->create();
    }

    /**
     * A merchant who owns a store. Pass factory states such as `expired` or
     * `suspended` to change the store's standing.
     */
    protected function merchantStore(string ...$states): Store
    {
        $factory = Store::factory();

        foreach ($states as $state) {
            $factory = $factory->{$state}();
        }

        return $factory->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function productIn(Store $store, array $attributes = []): Product
    {
        $attributes['category_id'] ??= Category::query()->value('id') ?? Category::factory()->create()->getKey();

        return Product::factory()->for($store)->create($attributes);
    }

    /**
     * Sign in to the merchant portal as the owner of a store.
     */
    protected function actingAsMerchant(?Store $store = null): Store
    {
        $store ??= $this->merchantStore();

        $this->actingAs($store->owner()->firstOrFail());

        return $store;
    }

    protected function actingAsAdmin(): User
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        return $admin;
    }

    /**
     * A valid body for the merchant's product form.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function productForm(array $overrides = []): array
    {
        return [
            'title' => 'حذاء رياضي خفيف',
            'type' => 'physical',
            'status' => 'active',
            'category_id' => Category::factory()->create()->getKey(),
            'short_description' => 'حذاء مريح للمشي اليومي.',
            'description' => 'حذاء رياضي خفيف الوزن بنعل مرن ومقاسات متعددة.',
            'price' => '150000',
            'main_image' => PlaceholderImage::upload('main.png'),
            ...$overrides,
        ];
    }

    protected function actingAsBuyer(?User $buyer = null): User
    {
        return Sanctum::actingAs($buyer ?? $this->buyer());
    }

    /**
     * A direct-order checkout body that echoes the current prices, the way
     * the mobile confirmation screen does.
     *
     * @param  array<int, int>  $quantities  Quantity keyed by product id.
     * @return array<string, mixed>
     */
    protected function checkoutPayload(array $quantities): array
    {
        return [
            'source' => CheckoutService::SOURCE_DIRECT,
            'items' => collect($quantities)
                ->map(fn (int $quantity, int $id): array => ['product_id' => $id, 'quantity' => $quantity])
                ->values()->all(),
            'expected_prices' => Product::withTrashed()->findMany(array_keys($quantities))
                ->map(fn (Product $product): array => ['product_id' => $product->id, 'unit_price' => $product->effective_price])
                ->all(),
        ];
    }

    /**
     * @param  array<int, int>  $quantities  Quantity keyed by product id.
     * @param  array<string, mixed>  $overrides
     */
    protected function postCheckout(array $quantities, array $overrides = [], ?string $key = null): TestResponse
    {
        return $this->postJson(
            '/api/v1/checkouts',
            [...$this->checkoutPayload($quantities), ...$overrides],
            ['Idempotency-Key' => $key ?? (string) Str::uuid()],
        );
    }

    /**
     * Create real orders through the checkout service.
     *
     * @param  array<int, int>  $quantities  Quantity keyed by product id.
     */
    protected function placeOrder(User $buyer, array $quantities): CheckoutGroup
    {
        return app(CheckoutService::class)
            ->checkout($buyer, $this->checkoutPayload($quantities), (string) Str::uuid())
            ->load('storeOrders.items');
    }
}
