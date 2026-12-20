<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\PromotionBanner;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read side of the public marketplace. Every query starts from the
 * `visibleToBuyers` scopes, so BR-010 cannot be forgotten by an endpoint.
 */
class CatalogService
{
    public const SORT_NEWEST = 'newest';

    public const SORT_PRICE_ASC = 'price_asc';

    public const SORT_PRICE_DESC = 'price_desc';

    public const SORTS = [self::SORT_NEWEST, self::SORT_PRICE_ASC, self::SORT_PRICE_DESC];

    /**
     * Product cards for a list. Each filter and each sort order is backed by
     * an index (see the catalogue migration). Filtering by a parent category
     * automatically includes products in its active subcategories.
     *
     * @param  array{q?: string|null, category_id?: int|null, tag_id?: int|null, governorate_id?: int|null, store_id?: int|null, type?: string|null, sort?: string|null}  $filters
     * @return Builder<Product>
     */
    public function products(array $filters = []): Builder
    {
        $categoryIds = $this->expandCategoryIds($filters['category_id'] ?? null);

        $query = Product::query()
            ->select(Product::SUMMARY_COLUMNS)
            ->visibleToBuyers()
            ->with([
                'store:'.Store::SUMMARY_COLUMNS,
                'category:id,parent_id,name,slug,is_active',
                'category.parent:id,name,slug',
            ])
            ->search($filters['q'] ?? null)
            // `visibleToBuyers` joins stores and categories, so product columns are qualified.
            ->when($filters['store_id'] ?? null, fn (Builder $query, $id) => $query->where('products.store_id', $id))
            ->when($categoryIds, fn (Builder $query, array $ids) => count($ids) === 1
                ? $query->where('products.category_id', $ids[0])
                : $query->whereIn('products.category_id', $ids))
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('products.type', $type))
            ->when($filters['governorate_id'] ?? null, fn (Builder $query, $id) => $query->where('stores.governorate_id', $id))
            // Semi-join on the (tag_id, product_id) index; the tags table is not touched.
            ->when($filters['tag_id'] ?? null, fn (Builder $query, $id) => $query->whereIn(
                'products.id', DB::table('product_tag')->select('product_id')->where('tag_id', $id),
            ));

        // The tie-breaker runs in the same direction as the price: an index
        // can only deliver an ordering whose columns all go the same way.
        return match ($filters['sort'] ?? self::SORT_NEWEST) {
            self::SORT_PRICE_ASC => $query->orderBy('products.effective_price')->orderBy('products.id'),
            self::SORT_PRICE_DESC => $query->orderByDesc('products.effective_price')->orderByDesc('products.id'),
            default => $query->orderByDesc('products.id'),
        };
    }

    public function product(int|string $id): Product
    {
        return Product::query()
            ->visibleToBuyers()
            ->with([
                'store' => fn ($store) => $store->with('governorate'),
                'category:id,parent_id,name,slug,is_active',
                'category.parent:id,name,slug',
                'tags' => fn ($tags) => $tags->active()->select(['tags.id', 'name', 'slug']),
                'images',
            ])
            ->findOrFail($id);
    }

    /**
     * @param  array{q?: string|null, governorate_id?: int|null}  $filters
     * @return Builder<Store>
     */
    public function stores(array $filters = []): Builder
    {
        return Store::query()
            ->visibleToBuyers()
            ->with('governorate')
            ->searchPrefix($filters['q'] ?? null, ['name'])
            ->when($filters['governorate_id'] ?? null, fn (Builder $query, $id) => $query->where('governorate_id', $id))
            ->orderByDesc('id');
    }

    public function store(int|string $id): Store
    {
        return Store::query()->visibleToBuyers()->with('governorate')->findOrFail($id);
    }

    /**
     * Newest eligible banners for the home screen (BR-050).
     *
     * @return Collection<int, PromotionBanner>
     */
    public function banners(): Collection
    {
        return PromotionBanner::query()
            ->visibleToBuyers()
            ->with([
                'product' => fn ($product) => $product->select(Product::SUMMARY_COLUMNS),
                'product.store:'.Store::SUMMARY_COLUMNS,
                'product.category:id,parent_id,name,slug,is_active',
            ])
            ->orderByDesc('id')
            ->limit(config('marketplace.limits.home_banners'))
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function latestProducts(): Collection
    {
        return $this->products()->limit(config('marketplace.limits.home_products'))->get();
    }

    /**
     * Active root categories with their active subcategories eager-loaded.
     *
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return Category::query()
            ->active()
            ->roots()
            ->with(['activeChildren:id,parent_id,name,slug'])
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'slug']);
    }

    /**
     * @return list<int>|null
     */
    private function expandCategoryIds(mixed $categoryId): ?array
    {
        if ($categoryId === null || $categoryId === '') {
            return null;
        }

        $id = (int) $categoryId;

        if ($id < 1) {
            return null;
        }

        $childIds = Category::query()
            ->active()
            ->where('parent_id', $id)
            ->pluck('id')
            ->map(intval(...))
            ->all();

        return [$id, ...$childIds];
    }
}
