<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Enums\ProductCurrency;
use App\Models\CartItem;
use App\Models\CheckoutGroup;
use App\Models\Store;
use App\Models\StoreOrder;
use App\Services\ExchangeRateService;
use App\Services\OrderTransitionService;
use App\Services\StoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The binding acceptance scenario and its failure modes
 * (docs/05-CHECKOUT-ORDERS.md, docs/11-TEST-PLAN.md CHECK-001..015).
 */
class CheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    /** CHECK-001, CHECK-002 */
    public function test_cart_with_three_items_from_store_x_and_two_from_store_y_becomes_one_group_with_two_isolated_orders(): void
    {
        $buyer = $this->actingAsBuyer();
        $storeX = $this->merchantStore();
        $storeY = $this->merchantStore();

        $x = [
            $this->productIn($storeX, ['price' => '1000.00']),
            $this->productIn($storeX, ['price' => '2500.50']),
            $this->productIn($storeX, ['price' => '4000.00']),
        ];
        $y = [
            $this->productIn($storeY, ['price' => '300.00']),
            $this->productIn($storeY, ['price' => '700.25']),
        ];

        foreach ([...$x, ...$y] as $index => $product) {
            CartItem::factory()->for($buyer, 'buyer')->for($product)->create(['quantity' => $index === 0 ? 2 : 1]);
        }

        $response = $this->postJson('/api/v1/checkouts', [
            'source' => 'cart',
            'buyer_note' => 'اتصل قبل الشحن',
            'expected_prices' => collect([...$x, ...$y])->map(fn ($p) => ['product_id' => $p->id, 'unit_price' => $p->effective_price])->all(),
            // Hostile extras: none of these may influence the order.
            'buyer_id' => 999, 'store_id' => $storeY->id, 'total_amount' => '1.00', 'status' => 'completed',
        ], ['Idempotency-Key' => (string) Str::uuid()]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data.store_orders')
            ->assertJsonPath('data.total_amount', '9500.75')
            ->assertJsonPath('data.active_total_amount', '9500.75')
            ->assertJsonPath('data.currency', 'SYP')
            ->assertJsonPath('data.store_orders.0.store.id', $storeX->id)
            ->assertJsonPath('data.store_orders.0.status', 'pending')
            ->assertJsonPath('data.store_orders.0.total_amount', '8500.50')
            ->assertJsonCount(3, 'data.store_orders.0.items')
            ->assertJsonPath('data.store_orders.1.store.id', $storeY->id)
            ->assertJsonPath('data.store_orders.1.total_amount', '1000.25')
            ->assertJsonCount(2, 'data.store_orders.1.items');

        $group = CheckoutGroup::query()->sole();
        $this->assertSame($buyer->id, $group->buyer_id);
        $this->assertSame(sprintf('CG-%06d', $group->id), $response->json('data.code'));
        $this->assertSame(2, StoreOrder::query()->count());

        $orderX = StoreOrder::query()->where('store_id', $storeX->id)->sole();
        $this->assertSame($buyer->name, $orderX->buyer_name_snapshot);
        $this->assertSame($buyer->phone, $orderX->buyer_phone_snapshot);
        $this->assertSame('اتصل قبل الشحن', $orderX->buyer_note);
        $this->assertSame(OrderStatus::Pending, $orderX->status);

        // Snapshots: the authoritative SYP unit price, and quantity x unit price.
        $this->assertDatabaseHas('order_items', ['store_order_id' => $orderX->id, 'product_id' => $x[0]->id, 'quantity' => 2, 'unit_price' => '1000.00', 'line_total' => '2000.00', 'product_title_snapshot' => $x[0]->title]);
        $this->assertDatabaseHas('order_items', ['store_order_id' => $orderX->id, 'product_id' => $x[2]->id, 'unit_price' => '4000.00', 'line_total' => '4000.00']);

        // One initial history row (null -> pending) per store order, and an emptied cart.
        $this->assertDatabaseCount('order_status_histories', 2);
        $this->assertDatabaseHas('order_status_histories', ['store_order_id' => $orderX->id, 'from_status' => null, 'to_status' => 'pending', 'actor_user_id' => $buyer->id]);
        $this->assertSame(0, $buyer->cartItems()->count());

        // The buyer sees the group with each store's order and its own status.
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(1, 'data')->assertJsonCount(2, 'data.0.store_orders');
        $this->getJson("/api/v1/orders/{$group->id}")->assertOk()->assertJsonPath('data.store_orders.1.status', 'pending');
    }

    /** CHECK-014, CHECK-015 */
    public function test_direct_order_leaves_the_cart_alone_and_mixed_product_types_share_one_store_order(): void
    {
        $buyer = $this->actingAsBuyer();
        $store = $this->merchantStore();
        $physical = $this->productIn($store, ['price' => '100.00']);
        $digital = $this->productIn($store, ['price' => '50.00', 'type' => 'digital']);
        CartItem::factory()->for($buyer, 'buyer')->for($physical)->create(['quantity' => 7]);

        $this->postCheckout([$physical->id => 1, $digital->id => 2])
            ->assertCreated()
            ->assertJsonCount(1, 'data.store_orders')
            ->assertJsonPath('data.store_orders.0.total_amount', '200.00')
            ->assertJsonPath('data.store_orders.0.items.1.type', 'digital');

        $this->assertSame(7, $buyer->cartItems()->sole()->quantity);
    }

    /** CHECK-008, CHECK-012 */
    public function test_a_price_that_differs_from_what_the_buyer_confirmed_is_a_conflict_and_creates_nothing(): void
    {
        $this->actingAsBuyer();
        $product = $this->productIn($this->merchantStore(), ['price' => '12000.00']);
        $payload = $this->checkoutPayload([$product->id => 1]);

        $product->update(['price' => '13000.00']);

        $this->postJson('/api/v1/checkouts', $payload, ['Idempotency-Key' => 'price-changed-1'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CART_CHANGED')
            ->assertJsonPath('errors.items.0.product_id', $product->id)
            ->assertJsonPath('errors.items.0.reason', 'PRICE_CHANGED')
            ->assertJsonPath('errors.items.0.current_price', '13000.00');

        // A buyer "choosing" a lower price gets the same answer: the database price rules.
        $this->postCheckout([$product->id => 1], ['expected_prices' => [['product_id' => $product->id, 'unit_price' => '1.00']]])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CART_CHANGED');

        // Not confirming a price at all is not a way around the comparison either.
        $other = $this->productIn($this->merchantStore());
        $this->postCheckout([$product->id => 1], ['expected_prices' => [['product_id' => $other->id, 'unit_price' => $other->price]]])
            ->assertStatus(409)
            ->assertJsonPath('errors.items.0.reason', 'PRICE_NOT_CONFIRMED');

        $this->assertDatabaseCount('checkout_groups', 0);
        $this->assertDatabaseCount('store_orders', 0);
        $this->assertDatabaseCount('checkout_idempotency_keys', 0);
    }

    /** CHECK-009, STORE-007, STORE-008 */
    public function test_one_unavailable_store_or_product_blocks_the_whole_checkout_with_no_partial_order(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $this->actingAsBuyer();
        $good = $this->productIn($this->merchantStore());

        $cases = [
            'STORE_SUBSCRIPTION_EXPIRED' => $this->productIn($this->merchantStore('expired')),
            'STORE_UNAVAILABLE' => $this->productIn($this->merchantStore('suspended')),
            'PRODUCT_UNAVAILABLE' => $this->productIn($this->merchantStore(), ['status' => 'inactive']),
        ];

        foreach ($cases as $reason => $product) {
            $this->postCheckout([$good->id => 1, $product->id => 1])
                ->assertStatus(409)
                ->assertJsonPath('code', 'CART_CHANGED')
                ->assertJsonCount(1, 'errors.items')
                ->assertJsonPath('errors.items.0.product_id', $product->id)
                ->assertJsonPath('errors.items.0.reason', $reason);
        }

        $deleted = $this->productIn($this->merchantStore());
        $payload = $this->checkoutPayload([$deleted->id => 1]);
        $deleted->delete();
        $this->postJson('/api/v1/checkouts', $payload, ['Idempotency-Key' => 'deleted-product'])
            ->assertStatus(409)
            ->assertJsonPath('errors.items.0.reason', 'PRODUCT_UNAVAILABLE');

        $this->assertDatabaseCount('store_orders', 0);
    }

    public function test_a_store_suspended_after_the_buyer_filled_the_cart_cannot_receive_the_order(): void
    {
        $buyer = $this->actingAsBuyer();
        $store = $this->merchantStore();
        $product = $this->productIn($store);
        CartItem::factory()->for($buyer, 'buyer')->for($product)->create();

        app(StoreService::class)->suspend($store, $this->admin());

        $this->postJson('/api/v1/checkouts', [
            'source' => 'cart',
            'expected_prices' => [['product_id' => $product->id, 'unit_price' => $product->price]],
        ], ['Idempotency-Key' => 'after-suspension'])->assertStatus(409)->assertJsonPath('errors.items.0.reason', 'STORE_UNAVAILABLE');

        $this->assertSame(1, $buyer->cartItems()->count());
    }

    /** CHECK-010, CHECK-011 */
    public function test_the_same_idempotency_key_returns_the_same_group_and_a_different_payload_is_refused(): void
    {
        $buyer = $this->actingAsBuyer();
        $product = $this->productIn($this->merchantStore(), ['price' => '500.00']);

        $first = $this->postCheckout([$product->id => 2], key: 'retry-key-0001')->assertCreated();
        $second = $this->postCheckout([$product->id => 2], key: 'retry-key-0001')->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame($first->json('data.store_orders.0.id'), $second->json('data.store_orders.0.id'));
        $this->assertDatabaseCount('checkout_groups', 1);
        $this->assertDatabaseCount('store_orders', 1);
        $this->assertDatabaseCount('order_items', 1);

        $this->postCheckout([$product->id => 3], key: 'retry-key-0001')
            ->assertStatus(409)
            ->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');

        // Keys are scoped per buyer: another buyer may use the same value.
        $this->actingAsBuyer();
        $this->postCheckout([$product->id => 1], key: 'retry-key-0001')->assertCreated();
        $this->assertDatabaseCount('checkout_groups', 2);
        $this->assertSame(1, $buyer->checkoutGroups()->count());
    }

    /** CHECK-013 */
    public function test_invalid_checkout_requests_are_rejected_with_422(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->actingAsBuyer();
        $product = $this->productIn($this->merchantStore());
        $price = [['product_id' => $product->id, 'unit_price' => $product->price]];
        $headers = ['Idempotency-Key' => 'validation-key'];

        // Empty cart.
        $this->postJson('/api/v1/checkouts', ['source' => 'cart', 'expected_prices' => $price], $headers)
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        // Missing Idempotency-Key header.
        $this->postJson('/api/v1/checkouts', $this->checkoutPayload([$product->id => 1]))
            ->assertStatus(422)->assertJsonValidationErrors('idempotency_key');

        $invalid = [
            'unknown source' => ['source' => 'gift'],
            'no items' => ['items' => []],
            'zero quantity' => ['items' => [['product_id' => $product->id, 'quantity' => 0]]],
            'quantity above 99' => ['items' => [['product_id' => $product->id, 'quantity' => 100]]],
            'duplicate product' => ['items' => [['product_id' => $product->id, 'quantity' => 1], ['product_id' => $product->id, 'quantity' => 2]]],
            'float price' => ['expected_prices' => [['product_id' => $product->id, 'unit_price' => 12.5]]],
            'negative price' => ['expected_prices' => [['product_id' => $product->id, 'unit_price' => '-5']]],
            'too many lines' => ['items' => array_map(fn (int $id): array => ['product_id' => $id, 'quantity' => 1], range(1, 31))],
            'unknown governorate' => ['governorate_id' => 999999],
            'long note' => ['buyer_note' => str_repeat('a', 501)],
        ];

        foreach ($invalid as $case => $overrides) {
            $this->postCheckout([$product->id => 1], $overrides)->assertStatus(422, $case);
        }

        $this->assertDatabaseCount('checkout_groups', 0);
    }

    /** CHECK-004, CHECK-005 */
    public function test_buyer_cancels_only_the_pending_order_of_one_store(): void
    {
        $buyer = $this->actingAsBuyer();
        $group = $this->placeOrder($buyer, [
            $this->productIn($this->merchantStore(), ['price' => '100.00'])->id => 1,
            $this->productIn($this->merchantStore(), ['price' => '40.00'])->id => 1,
        ]);
        [$orderX, $orderY] = $group->storeOrders->all();

        $this->postJson("/api/v1/store-orders/{$orderX->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.can_cancel', false)
            ->assertJsonCount(2, 'data.history');

        $this->assertSame(OrderStatus::Pending, $orderY->refresh()->status);
        $this->assertSame($buyer->id, $orderX->refresh()->cancelled_by);
        $this->assertNotNull($orderX->cancelled_at);

        // The group stays, keeps its historical total and shows what is still active.
        $this->getJson("/api/v1/orders/{$group->id}")
            ->assertOk()
            ->assertJsonPath('data.total_amount', '140.00')
            ->assertJsonPath('data.active_total_amount', '40.00');

        // Cancelling twice, or after the store confirmed, is a conflict.
        $this->postJson("/api/v1/store-orders/{$orderX->id}/cancel")->assertStatus(409)->assertJsonPath('code', 'INVALID_ORDER_TRANSITION');

        app(OrderTransitionService::class)->transition($orderY, OrderStatus::Confirmed, Store::query()->findOrFail($orderY->store_id)->owner);
        $this->postJson("/api/v1/store-orders/{$orderY->id}/cancel")->assertStatus(409)->assertJsonPath('code', 'INVALID_ORDER_TRANSITION');
        $this->assertSame(OrderStatus::Confirmed, $orderY->refresh()->status);
    }

    public function test_buyer_cannot_read_or_cancel_another_buyers_orders(): void
    {
        $group = $this->placeOrder($this->buyer(), [$this->productIn($this->merchantStore())->id => 1]);
        $order = $group->storeOrders->first();

        $this->actingAsBuyer();

        $this->getJson("/api/v1/orders/{$group->id}")->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->getJson("/api/v1/store-orders/{$order->id}")->assertForbidden();
        $this->postJson("/api/v1/store-orders/{$order->id}/cancel")->assertForbidden();
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(0, 'data');

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
    }

    public function test_store_order_detail_shows_snapshots_and_history_even_after_the_product_changed(): void
    {
        $buyer = $this->actingAsBuyer();
        $product = $this->productIn($this->merchantStore(), ['title' => 'الاسم الأصلي', 'price' => '100.00']);
        $order = $this->placeOrder($buyer, [$product->id => 2])->storeOrders->first();

        $product->update(['title' => 'اسم جديد', 'price' => '999.00']);
        $product->delete();

        $this->getJson("/api/v1/store-orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'الاسم الأصلي')
            ->assertJsonPath('data.items.0.unit_price', '100.00')
            ->assertJsonPath('data.items.0.line_total', '200.00')
            ->assertJsonPath('data.history.0.to_status', 'pending')
            ->assertJsonPath('data.code', sprintf('SO-%06d', $order->id));
    }

    public function test_usd_products_checkout_in_syp_and_detect_exchange_rate_changes(): void
    {
        $this->actingAsBuyer();
        $product = $this->productIn($this->merchantStore(), [
            'price' => '10.00',
            'currency' => ProductCurrency::Usd,
        ]);

        // At default 150 SYP/USD rate, $10.00 = 1500.00 SYP.
        $this->postCheckout([$product->id => 2], [
            'expected_prices' => [['product_id' => $product->id, 'unit_price' => '1500.00']],
        ])->assertCreated()
            ->assertJsonPath('data.currency', 'SYP')
            ->assertJsonPath('data.total_amount', '3000.00')
            ->assertJsonPath('data.store_orders.0.items.0.unit_price', '1500.00');

        // After a cronjob updates the exchange rate to 180 SYP/USD, stale SYP price is rejected.
        app(ExchangeRateService::class)->updateUsdToSypRate('180');

        $this->postCheckout([$product->id => 1], [
            'expected_prices' => [['product_id' => $product->id, 'unit_price' => '1500.00']],
        ])->assertStatus(409)
            ->assertJsonPath('code', 'PRICE_CHANGED')
            ->assertJsonPath('errors.changes.0.current_price', '1800.00');
    }
}
