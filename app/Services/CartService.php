<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Server-side buyer cart (docs/05-CHECKOUT-ORDERS.md, section 2).
 */
class CartService
{
    /**
     * Cart rows with everything the API needs to render them and to flag
     * items that are no longer purchasable, in two queries regardless of size.
     *
     * @return Collection<int, CartItem>
     */
    public function items(User $buyer): Collection
    {
        return $buyer->cartItems()
            ->with([
                'product' => fn ($product) => $product->select(Product::SUMMARY_COLUMNS),
                'product.store:'.Store::SUMMARY_COLUMNS,
                'product.category:id,name,slug,is_active',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * Add a product, or increase its quantity if it is already in the cart
     * (capped at the per-line maximum).
     *
     * A single INSERT ... ON DUPLICATE KEY UPDATE statement: two simultaneous
     * "add" requests for the same product can neither create two rows nor lose
     * an increment.
     */
    public function add(User $buyer, int $productId, int $quantity): CartItem
    {
        if (! Product::query()->visibleToBuyers()->whereKey($productId)->exists()) {
            throw BusinessException::invalid('هذا المنتج غير متاح حاليًا.', ['product_id' => ['هذا المنتج غير متاح حاليًا.']]);
        }

        $this->ensureRoomFor($buyer, $productId);

        $maximum = (int) config('marketplace.limits.cart_quantity');

        CartItem::query()->upsert(
            [['buyer_id' => $buyer->getKey(), 'product_id' => $productId, 'quantity' => $quantity]],
            ['buyer_id', 'product_id'],
            ['quantity' => DB::raw("LEAST({$maximum}, quantity + VALUES(quantity))")],
        );

        return $buyer->cartItems()->where('product_id', $productId)->firstOrFail();
    }

    public function setQuantity(CartItem $item, int $quantity): CartItem
    {
        $item->quantity = $quantity;
        $item->save();

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    /**
     * A cart can never hold more lines than one checkout accepts.
     */
    private function ensureRoomFor(User $buyer, int $productId): void
    {
        $limit = (int) config('marketplace.limits.cart_lines');

        $otherLines = $buyer->cartItems()->where('product_id', '!=', $productId)->count();

        if ($otherLines >= $limit) {
            $message = "لا يمكن أن تحتوي السلة على أكثر من {$limit} منتجًا مختلفًا.";

            throw BusinessException::invalid($message, ['product_id' => [$message]]);
        }
    }
}
