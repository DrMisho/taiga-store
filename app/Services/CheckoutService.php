<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\CartItem;
use App\Models\CheckoutGroup;
use App\Models\CheckoutIdempotencyKey;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreOrder;
use App\Models\User;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Multi-store checkout (docs/05-CHECKOUT-ORDERS.md).
 *
 * One atomic transaction produces one checkout group and one independent store
 * order per store. Either everything is created or nothing is: an unavailable
 * product or a changed price aborts the whole checkout with 409 CART_CHANGED.
 *
 * The client only ever supplies product ids and quantities. Prices, the split
 * by store and the buyer identity are all derived on the server.
 */
class CheckoutService
{
    public const SOURCE_CART = 'cart';

    public const SOURCE_DIRECT = 'direct';

    public function __construct(private readonly Settings $settings) {}

    /**
     * @param  array{source: string, items?: list<array{product_id: int, quantity: int}>, expected_prices: list<array{product_id: int, unit_price: string}>, buyer_note?: string|null, governorate_id?: int|null}  $payload
     */
    public function checkout(User $buyer, array $payload, string $idempotencyKey): CheckoutGroup
    {
        $fingerprint = $this->fingerprint($payload);

        if ($group = $this->replay($buyer, $idempotencyKey, $fingerprint)) {
            return $group;
        }

        try {
            // Retried on deadlock; every attempt starts from a clean transaction.
            return DB::transaction(
                fn (): CheckoutGroup => $this->place($buyer, $payload, $idempotencyKey, $fingerprint),
                3,
            );
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent request with the same key committed first. Our
            // transaction is rolled back, so this read sees its result.
            return $this->replay($buyer, $idempotencyKey, $fingerprint) ?? throw $exception;
        }
    }

    /**
     * BR-035: the same key and payload returns the original result; the same
     * key with a different payload is a conflict.
     */
    private function replay(User $buyer, string $idempotencyKey, string $fingerprint): ?CheckoutGroup
    {
        $record = CheckoutIdempotencyKey::query()
            ->where('buyer_id', $buyer->getKey())
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($record === null) {
            return null;
        }

        if (! hash_equals($record->request_hash, $fingerprint)) {
            throw BusinessException::conflict(
                'تم استخدام مفتاح Idempotency-Key نفسه مع طلب مختلف.',
                'IDEMPOTENCY_KEY_REUSED',
            );
        }

        return CheckoutGroup::query()->findOrFail($record->checkout_group_id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function place(User $buyer, array $payload, string $idempotencyKey, string $fingerprint): CheckoutGroup
    {
        // First statement of the transaction on purpose: a concurrent request
        // with the same key blocks here on the unique index until we finish.
        $record = new CheckoutIdempotencyKey;
        $record->buyer_id = $buyer->getKey();
        $record->idempotency_key = $idempotencyKey;
        $record->request_hash = $fingerprint;
        $record->save();

        $fromCart = $payload['source'] === self::SOURCE_CART;
        $quantities = $fromCart ? $this->cartQuantities($buyer) : $this->directQuantities($payload['items'] ?? []);

        $this->ensureCheckoutSize($quantities);

        $products = $this->loadProducts($quantities->keys());
        $expectedPrices = collect($payload['expected_prices'])->pluck('unit_price', 'product_id');

        $changes = $this->detectChanges($quantities, $products, $expectedPrices);

        if ($changes !== []) {
            throw BusinessException::conflict(
                'تغيّرت بعض المنتجات أو الأسعار. يرجى مراجعة السلة ثم إعادة التأكيد.',
                'CART_CHANGED',
                ['items' => $changes],
            );
        }

        $group = $this->createOrders($buyer, $payload, $quantities, $products);

        if ($fromCart) {
            CartItem::query()
                ->where('buyer_id', $buyer->getKey())
                ->whereIn('product_id', $quantities->keys())
                ->delete();
        }

        $record->checkout_group_id = $group->getKey();
        $record->save();

        return $group;
    }

    /**
     * @return Collection<int, int> Quantity keyed by product id.
     */
    private function cartQuantities(User $buyer): Collection
    {
        // Locked so a concurrent cart edit cannot change what is being ordered.
        return $buyer->cartItems()->lockForUpdate()->orderBy('id')->pluck('quantity', 'product_id');
    }

    /**
     * @param  list<array{product_id: int, quantity: int}>  $items
     * @return Collection<int, int> Quantity keyed by product id.
     */
    private function directQuantities(array $items): Collection
    {
        return collect($items)->mapWithKeys(
            fn (array $item): array => [(int) $item['product_id'] => (int) $item['quantity']],
        );
    }

    /**
     * @param  Collection<int, int>  $quantities
     */
    private function ensureCheckoutSize(Collection $quantities): void
    {
        if ($quantities->isEmpty()) {
            throw BusinessException::invalid('السلة فارغة.', ['items' => ['السلة فارغة.']]);
        }

        $limit = (int) config('marketplace.limits.checkout_lines');

        if ($quantities->count() > $limit) {
            $message = "لا يمكن أن يتجاوز الطلب {$limit} منتجًا مختلفًا.";

            throw BusinessException::invalid($message, ['items' => [$message]]);
        }
    }

    /**
     * Load the products and their stores with *locking* reads.
     *
     * A shared lock returns the latest committed row (not a stale snapshot)
     * and blocks a concurrent price change, deactivation or store suspension
     * until this checkout is done, so an order can never be created from a
     * state that was changed "at the same time". Rows are locked in id order
     * to avoid deadlocks.
     *
     * @param  Collection<int, int>  $productIds
     * @return Collection<int, Product>
     */
    private function loadProducts(Collection $productIds): Collection
    {
        $products = Product::withTrashed()
            ->with('category:id,is_active')
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->sharedLock()
            ->get()
            ->keyBy('id');

        $stores = Store::query()
            ->whereIn('id', $products->pluck('store_id')->unique())
            ->orderBy('id')
            ->sharedLock()
            ->get()
            ->keyBy('id');

        return $products->each(
            fn (Product $product) => $product->setRelation('store', $stores->get($product->store_id)),
        );
    }

    /**
     * Compare what the buyer confirmed with the current server-side truth.
     *
     * @param  Collection<int, int>  $quantities
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, string>  $expectedPrices
     * @return list<array{product_id: int, reason: string, current_price?: string}>
     */
    private function detectChanges(Collection $quantities, Collection $products, Collection $expectedPrices): array
    {
        $changes = [];

        foreach ($quantities->keys() as $productId) {
            $product = $products->get($productId);
            $reason = $product === null ? Product::REASON_PRODUCT_UNAVAILABLE : $product->unavailabilityReason();

            if ($reason !== null) {
                $changes[] = ['product_id' => $productId, 'reason' => $reason];
            } elseif (! $expectedPrices->has($productId)) {
                $changes[] = ['product_id' => $productId, 'reason' => 'PRICE_NOT_CONFIRMED', 'current_price' => $product->effective_price];
            } elseif (! Money::equals($expectedPrices->get($productId), $product->effective_price)) {
                $changes[] = ['product_id' => $productId, 'reason' => 'PRICE_CHANGED', 'current_price' => $product->effective_price];
            }
        }

        // The buyer confirmed a product that is no longer part of this checkout.
        foreach ($expectedPrices->keys()->diff($quantities->keys()) as $productId) {
            $changes[] = ['product_id' => (int) $productId, 'reason' => 'NOT_IN_CHECKOUT'];
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, int>  $quantities
     * @param  Collection<int, Product>  $products
     */
    private function createOrders(User $buyer, array $payload, Collection $quantities, Collection $products): CheckoutGroup
    {
        $currency = $this->settings->currency();
        $now = now();

        $lines = $quantities->map(function (int $quantity, int $productId) use ($products): array {
            $product = $products->get($productId);

            return [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $product->effective_price,
                'line_total' => Money::multiply($product->effective_price, $quantity),
            ];
        });

        $linesByStore = $lines->groupBy(fn (array $line): int => $line['product']->store_id)->sortKeys();

        $group = new CheckoutGroup;
        $group->buyer_id = $buyer->getKey();
        $group->currency = $currency;
        // Historical total, fixed at creation (BR-038).
        $group->total_amount = Money::sum($lines->pluck('line_total'));
        $group->save();

        foreach ($linesByStore as $storeId => $storeLines) {
            $order = new StoreOrder;
            $order->checkout_group_id = $group->getKey();
            $order->store_id = $storeId;
            $order->buyer_id = $buyer->getKey();
            // Identity snapshot from the authenticated account, never the request body.
            $order->buyer_name_snapshot = $buyer->name;
            $order->buyer_phone_snapshot = $buyer->phone;
            $order->buyer_governorate_id = $payload['governorate_id'] ?? null;
            $order->buyer_note = $payload['buyer_note'] ?? null;
            $order->total_amount = Money::sum($storeLines->pluck('line_total'));
            $order->currency = $currency;
            $order->status = OrderStatus::Pending;
            $order->save();

            OrderItem::query()->insert($storeLines->map(fn (array $line): array => [
                'store_order_id' => $order->getKey(),
                'product_id' => $line['product']->getKey(),
                'product_title_snapshot' => $line['product']->title,
                'product_type_snapshot' => $line['product']->type->value,
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());

            $history = new OrderStatusHistory;
            $history->store_order_id = $order->getKey();
            $history->actor_user_id = $buyer->getKey();
            $history->from_status = null;
            $history->to_status = OrderStatus::Pending;
            $history->save();
        }

        return $group;
    }

    /**
     * Canonical hash of the request, independent of array order and of how the
     * client formatted the prices.
     *
     * @param  array<string, mixed>  $payload
     */
    private function fingerprint(array $payload): string
    {
        $items = collect($payload['items'] ?? [])
            ->map(fn (array $item): array => [(int) $item['product_id'], (int) $item['quantity']])
            ->sortBy(0)->values();

        $prices = collect($payload['expected_prices'] ?? [])
            ->map(fn (array $price): array => [(int) $price['product_id'], Money::normalize($price['unit_price'])])
            ->sortBy(0)->values();

        return hash('sha256', (string) json_encode([
            $payload['source'],
            $items,
            $prices,
            $payload['buyer_note'] ?? null,
            isset($payload['governorate_id']) ? (int) $payload['governorate_id'] : null,
        ]));
    }
}
