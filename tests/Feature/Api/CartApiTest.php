<?php

namespace Tests\Feature\Api;

use App\Models\CartItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartApiTest extends TestCase
{
    use RefreshDatabase;

    /** CART-001 */
    public function test_adding_the_same_product_twice_keeps_one_row_and_caps_the_quantity_at_99(): void
    {
        $buyer = $this->actingAsBuyer();
        $product = $this->productIn($this->merchantStore(), ['price' => '1000.00']);

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.items_count', 1)
            ->assertJsonPath('data.stores.0.items.0.quantity', 5)
            ->assertJsonPath('data.total_amount', '5000.00');

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 99])
            ->assertOk()
            ->assertJsonPath('data.stores.0.items.0.quantity', 99);

        $this->assertSame(1, $buyer->cartItems()->count());
    }

    public function test_cart_is_grouped_by_store_and_quantity_can_be_set_or_the_line_removed(): void
    {
        $this->actingAsBuyer();
        $first = $this->productIn($this->merchantStore(), ['price' => '1000.00']);
        $second = $this->productIn($this->merchantStore(), ['price' => '300.00']);

        $this->postJson('/api/v1/cart/items', ['product_id' => $first->id, 'quantity' => 1]);
        $cart = $this->postJson('/api/v1/cart/items', ['product_id' => $second->id, 'quantity' => 2])
            ->assertJsonCount(2, 'data.stores')
            ->assertJsonPath('data.total_amount', '1600.00')
            ->assertJsonPath('data.stores.0.store.id', $first->store_id)
            ->assertJsonPath('data.stores.0.subtotal', '1000.00');

        $itemId = $cart->json('data.stores.1.items.0.id');

        $this->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 10])->assertOk()->assertJsonPath('data.total_amount', '4000.00');
        $this->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 100])->assertStatus(422);
        $this->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 0])->assertStatus(422);
        $this->deleteJson("/api/v1/cart/items/{$itemId}")->assertOk()->assertJsonCount(1, 'data.stores');
    }

    public function test_only_purchasable_products_can_be_added(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $this->actingAsBuyer();

        foreach ([
            $this->productIn($this->merchantStore('expired')),
            $this->productIn($this->merchantStore('suspended')),
            $this->productIn($this->merchantStore(), ['status' => 'inactive']),
        ] as $product) {
            $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 1])
                ->assertStatus(422)
                ->assertJsonValidationErrors('product_id');
        }

        $this->postJson('/api/v1/cart/items', ['product_id' => 999999, 'quantity' => 1])->assertStatus(422);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_items_that_became_unavailable_stay_in_the_cart_flagged_and_outside_the_total(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $buyer = $this->actingAsBuyer();
        $available = $this->productIn($this->merchantStore(), ['price' => '1000.00']);
        $expiredStore = $this->merchantStore();
        $stale = $this->productIn($expiredStore, ['price' => '700.00']);

        CartItem::factory()->for($buyer, 'buyer')->for($available)->create();
        CartItem::factory()->for($buyer, 'buyer')->for($stale)->create();
        $expiredStore->forceFill(['subscription_ends_at' => now()->subMinute()])->save();

        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.has_unavailable_items', true)
            ->assertJsonPath('data.total_amount', '1000.00')
            ->assertJsonPath('data.stores.1.items.0.is_available', false)
            ->assertJsonPath('data.stores.1.items.0.unavailable_reason', 'STORE_SUBSCRIPTION_EXPIRED')
            ->assertJsonPath('data.stores.1.subtotal', '0.00');
    }

    /** CART-002 */
    public function test_buyer_cannot_touch_another_buyers_cart_item(): void
    {
        $other = $this->buyer();
        $item = CartItem::factory()->for($other, 'buyer')->for($this->productIn($this->merchantStore()))->create(['quantity' => 4]);

        $this->actingAsBuyer();

        $this->patchJson("/api/v1/cart/items/{$item->id}", ['quantity' => 9])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->deleteJson("/api/v1/cart/items/{$item->id}")->assertForbidden();
        $this->getJson('/api/v1/cart')->assertJsonPath('data.items_count', 0);

        $this->assertSame(4, $item->refresh()->quantity);
    }
}
