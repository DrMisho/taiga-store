<?php

namespace Tests\Feature\Api;

use App\Enums\ProductCurrency;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_add_list_and_remove_favorite_products(): void
    {
        $buyer = $this->actingAsBuyer();
        $store = $this->merchantStore();
        $first = $this->productIn($store, ['price' => '1500.00']);
        $second = $this->productIn($store, ['price' => '10.00', 'currency' => ProductCurrency::Usd]);

        $this->postJson('/api/v1/favorites', ['product_id' => $first->id])
            ->assertOk()
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.price', '1500.00')
            ->assertJsonPath('data.is_favorite', true);

        // Adding the same product again is idempotent and keeps a single row.
        $this->postJson('/api/v1/favorites', ['product_id' => $first->id])
            ->assertOk()
            ->assertJsonPath('data.id', $first->id);

        $this->postJson('/api/v1/favorites', ['product_id' => $second->id])
            ->assertOk()
            ->assertJsonPath('data.id', $second->id)
            ->assertJsonPath('data.price', '1500.00')
            ->assertJsonPath('data.currency', 'SYP')
            ->assertJsonPath('data.is_favorite', true);

        $this->assertSame(2, $buyer->favoriteProducts()->count());

        // Newest favorited product appears first.
        $this->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.0.is_favorite', true)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonStructure(['data' => [['id', 'title', 'price', 'currency', 'is_favorite', 'favorited_at', 'store', 'category']], 'links', 'meta']);

        $this->deleteJson("/api/v1/favorites/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.product_id', $first->id)
            ->assertJsonPath('data.is_favorite', false);

        // Removing again is idempotent.
        $this->deleteJson("/api/v1/favorites/{$first->id}")->assertOk();

        $this->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);
    }

    public function test_only_visible_products_can_be_favorited_and_hidden_products_disappear_from_list(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $this->actingAsBuyer();
        $store = $this->merchantStore();
        $visible = $this->productIn($store);

        foreach ([
            $this->productIn($this->merchantStore('expired')),
            $this->productIn($this->merchantStore('suspended')),
            $this->productIn($this->merchantStore(), ['status' => 'inactive']),
            $this->productIn($this->merchantStore(), ['category_id' => Category::factory()->inactive()->create()->id]),
        ] as $product) {
            $this->postJson('/api/v1/favorites', ['product_id' => $product->id])
                ->assertStatus(422)
                ->assertJsonValidationErrors('product_id');
        }

        $this->postJson('/api/v1/favorites', ['product_id' => 999999])->assertStatus(422);
        $this->assertDatabaseCount('favorite_products', 0);

        $this->postJson('/api/v1/favorites', ['product_id' => $visible->id])->assertOk();
        $visible->forceFill(['status' => 'inactive'])->save();

        // Hidden products must not appear in GET /favorites (BR-010), while still removable.
        $this->getJson('/api/v1/favorites')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson("/api/v1/favorites/{$visible->id}")->assertOk();
        $this->assertDatabaseCount('favorite_products', 0);
    }

    public function test_favorites_are_isolated_per_buyer_and_restricted_to_active_buyers(): void
    {
        $product = $this->productIn($this->merchantStore());

        // Unauthenticated requests are rejected.
        $this->getJson('/api/v1/favorites')->assertUnauthorized();
        $this->postJson('/api/v1/favorites', ['product_id' => $product->id])->assertUnauthorized();
        $this->deleteJson("/api/v1/favorites/{$product->id}")->assertUnauthorized();

        // Merchant and admin accounts cannot use buyer favorite endpoints.
        $this->actingAs($this->merchantStore()->owner, 'sanctum');
        $this->getJson('/api/v1/favorites')->assertForbidden();
        $this->postJson('/api/v1/favorites', ['product_id' => $product->id])->assertForbidden();

        // Buyer A favorites the product; Buyer B cannot see or remove Buyer A's favorite.
        $buyerA = $this->actingAsBuyer();
        $this->postJson('/api/v1/favorites', ['product_id' => $product->id])->assertOk();

        $this->actingAsBuyer();
        $this->getJson('/api/v1/favorites')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson("/api/v1/favorites/{$product->id}")->assertOk();
        $this->assertSame(1, $buyerA->favoriteProducts()->count());

        // Suspended buyer is blocked.
        $suspended = User::factory()->suspended()->create();
        $this->actingAs($suspended, 'sanctum');
        $this->getJson('/api/v1/favorites')->assertForbidden();
    }

    public function test_catalog_endpoints_mark_favorite_products_for_authenticated_buyer(): void
    {
        $store = $this->merchantStore();
        $favorited = $this->productIn($store);
        $other = $this->productIn($store);

        // Guests always see is_favorite = false.
        $this->getJson("/api/v1/products/{$favorited->id}")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', false);

        $this->actingAsBuyer();
        $this->postJson('/api/v1/favorites', ['product_id' => $favorited->id])->assertOk();

        $this->getJson("/api/v1/products/{$favorited->id}")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true);

        $this->getJson("/api/v1/products/{$other->id}")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', false);

        $products = collect($this->getJson('/api/v1/products')->assertOk()->json('data'))->keyBy('id');
        $this->assertTrue($products->get($favorited->id)['is_favorite']);
        $this->assertFalse($products->get($other->id)['is_favorite']);
    }
}
