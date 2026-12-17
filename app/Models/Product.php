<?php

namespace App\Models;

use App\Enums\ProductCurrency;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Concerns\Searchable;
use App\Services\ExchangeRateService;
use App\Support\MediaStorage;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\JoinClause;

/**
 * `store_id`, `slug` and `main_image_path` are assigned by ProductService and
 * can never come from a request payload. `effective_price` stores the SYP
 * price for index-backed sorting and is kept in sync on save and whenever
 * the unified exchange rate changes.
 */
#[Fillable([
    'category_id', 'title', 'sku', 'type', 'short_description', 'description',
    'price', 'currency', 'status', 'specifications',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, Searchable, SoftDeletes;

    public const REASON_PRODUCT_UNAVAILABLE = 'PRODUCT_UNAVAILABLE';

    public const REASON_STORE_UNAVAILABLE = 'STORE_UNAVAILABLE';

    public const REASON_SUBSCRIPTION_EXPIRED = 'STORE_SUBSCRIPTION_EXPIRED';

    /**
     * Columns needed to render a product card and to decide purchasability.
     * Lists never load the long description or the specifications.
     */
    public const SUMMARY_COLUMNS = [
        'id', 'store_id', 'category_id', 'title', 'type', 'short_description',
        'price', 'currency', 'effective_price', 'main_image_path', 'status', 'created_at', 'deleted_at',
    ];

    /** InnoDB ignores full-text tokens shorter than innodb_ft_min_token_size. */
    private const FULLTEXT_MIN_TOKEN_LENGTH = 3;

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            $product->currency ??= ProductCurrency::Syp;
            $product->attributes['effective_price'] = app(ExchangeRateService::class)->toSyp(
                $product->price,
                $product->currency,
            );
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'currency' => ProductCurrency::class,
            'price' => 'decimal:2',
            'effective_price' => 'decimal:2',
            'specifications' => 'array',
        ];
    }

    /**
     * Products buyers may see and order right now (BR-010). The single
     * definition of public visibility, reused by every catalogue endpoint,
     * the banner feed, the cart and checkout.
     *
     * The store and the category are joined rather than tested with EXISTS,
     * and joined with STRAIGHT_JOIN so the database always starts from
     * `products`: it walks a products index in the requested order and stops
     * at the page size. Left to choose, the optimizer starts from `stores`,
     * collects every visible product and sorts them (seconds at 500k rows).
     *
     * Because `stores` and `categories` are joined, callers must qualify
     * product columns in later clauses (`products.id`, not `id`). Columns
     * already selected are qualified here; the default is `products.*`.
     */
    #[Scope]
    protected function visibleToBuyers(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), ProductStatus::Active)
            ->straightJoin('stores', fn (JoinClause $join) => Store::constrainVisibility(
                $join->on('stores.id', '=', $query->qualifyColumn('store_id')),
            ))
            ->straightJoin('categories', fn (JoinClause $join) => $join
                ->on('categories.id', '=', $query->qualifyColumn('category_id'))
                ->where('categories.is_active', true));

        $query->getQuery()->columns = array_map(
            fn (mixed $column): mixed => is_string($column) ? $query->qualifyColumn($column) : $column,
            $query->getQuery()->columns ?? ['*'],
        );
    }

    /**
     * Keyword search over title and short description using the FULLTEXT index
     * (every word must match as a prefix). Queries made only of very short words
     * fall back to an indexed "title starts with" lookup.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', (string) $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return;
        }

        $indexable = array_filter($words, fn (string $word): bool => mb_strlen($word) >= self::FULLTEXT_MIN_TOKEN_LENGTH);

        if ($indexable === []) {
            $query->searchPrefix(implode(' ', $words), ['title']);

            return;
        }

        $expression = implode(' ', array_map(fn (string $word): string => "+{$word}*", $indexable));

        $query->whereFullText($query->qualifyColumns(['title', 'short_description']), $expression, ['mode' => 'boolean']);
    }

    /**
     * Why this product cannot be purchased right now, or null when it can.
     * Requires the `store` and `category` relations to be loaded.
     */
    public function unavailabilityReason(): ?string
    {
        return match (true) {
            $this->trashed(),
            $this->status !== ProductStatus::Active,
            ! $this->category->is_active => self::REASON_PRODUCT_UNAVAILABLE,
            $this->store->isSuspended() => self::REASON_STORE_UNAVAILABLE,
            ! $this->store->hasValidSubscription() => self::REASON_SUBSCRIPTION_EXPIRED,
            default => null,
        };
    }

    public function isPurchasable(): bool
    {
        return $this->unavailabilityReason() === null;
    }

    public function isUsd(): bool
    {
        return ($this->currency ?? ProductCurrency::Syp) === ProductCurrency::Usd;
    }

    /**
     * The authoritative buyer-facing unit price in SYP. Computed live from the
     * product's price, currency and the unified exchange rate so buyers always
     * receive the up-to-date SYP price.
     *
     * @return Attribute<string, never>
     */
    protected function effectivePrice(): Attribute
    {
        return Attribute::get(fn (): string => app(ExchangeRateService::class)->toSyp(
            $this->price,
            $this->currency ?? ProductCurrency::Syp,
        ));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function mainImageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => MediaStorage::url($this->main_image_path));
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<PromotionBanner, $this>
     */
    public function banners(): HasMany
    {
        return $this->hasMany(PromotionBanner::class);
    }

    /**
     * @return HasMany<FavoriteProduct, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(FavoriteProduct::class);
    }
}
