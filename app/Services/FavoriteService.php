<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\FavoriteProduct;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Buyer favorites (wishlist): scoped strictly to the authenticated buyer and
 * governed by the same public-visibility rules (BR-010) as the catalogue.
 */
class FavoriteService
{
    /**
     * Visible products favorited by this buyer, newest favorited first.
     *
     * @return Builder<Product>
     */
    public function products(User $buyer): Builder
    {
        return Product::query()
            ->select(Product::SUMMARY_COLUMNS)
            ->join('favorite_products', function (JoinClause $join) use ($buyer): void {
                $join->on('favorite_products.product_id', '=', 'products.id')
                    ->where('favorite_products.buyer_id', $buyer->getKey());
            })
            ->visibleToBuyers()
            ->addSelect('favorite_products.created_at as favorited_at')
            ->with(['store:'.Store::SUMMARY_COLUMNS, 'category:id,name,slug,is_active'])
            ->orderByDesc('favorite_products.id');
    }

    /**
     * Idempotently add a visible product to the buyer's favorites.
     */
    public function add(User $buyer, int $productId): Product
    {
        $product = Product::query()
            ->select(Product::SUMMARY_COLUMNS)
            ->visibleToBuyers()
            ->with(['store:'.Store::SUMMARY_COLUMNS, 'category:id,name,slug,is_active'])
            ->whereKey($productId)
            ->first();

        if ($product === null) {
            throw BusinessException::invalid('هذا المنتج غير متاح حاليًا.', ['product_id' => ['هذا المنتج غير متاح حاليًا.']]);
        }

        $this->ensureRoomFor($buyer, $productId);

        FavoriteProduct::query()->upsert(
            [['buyer_id' => $buyer->getKey(), 'product_id' => $productId]],
            ['buyer_id', 'product_id'],
            ['updated_at'],
        );

        $favorite = $buyer->favoriteProducts()->where('product_id', $productId)->firstOrFail();

        $product->setAttribute('is_favorite', true);
        $product->setAttribute('favorited_at', $favorite->created_at);

        return $product;
    }

    /**
     * Remove a product from the buyer's favorites (idempotent).
     */
    public function remove(User $buyer, int $productId): bool
    {
        return $buyer->favoriteProducts()
            ->where('product_id', $productId)
            ->delete() > 0;
    }

    /**
     * Annotate a list of products with `is_favorite` in at most one indexed query.
     *
     * @param  iterable<mixed>  $products
     */
    public function attachFlags(iterable $products, ?User $user): void
    {
        $items = [];

        foreach ($products as $product) {
            if ($product instanceof Product) {
                $items[] = $product;
            }
        }

        if ($items === []) {
            return;
        }

        if (! $user?->isBuyer() || $user->isSuspended()) {
            foreach ($items as $product) {
                $product->setAttribute('is_favorite', false);
            }

            return;
        }

        $favoriteIds = $user->favoriteProducts()
            ->whereIn('product_id', array_map(fn (Product $product): int => $product->id, $items))
            ->pluck('product_id')
            ->flip();

        foreach ($items as $product) {
            $product->setAttribute('is_favorite', $favoriteIds->has($product->id));
        }
    }

    /**
     * Prevent unbounded growth of a single buyer's favorites list.
     */
    private function ensureRoomFor(User $buyer, int $productId): void
    {
        $limit = (int) config('marketplace.limits.favorites', 200);

        $otherFavorites = $buyer->favoriteProducts()->where('product_id', '!=', $productId)->count();

        if ($otherFavorites >= $limit) {
            $message = "لا يمكن حفظ أكثر من {$limit} منتجًا في المفضلة.";

            throw BusinessException::invalid($message, ['product_id' => [$message]]);
        }
    }
}
