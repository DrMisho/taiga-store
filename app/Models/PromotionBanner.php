<?php

namespace App\Models;

use App\Support\MediaStorage;
use Database\Factories\PromotionBannerFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Written only by PromotionBannerService, which enforces ownership of the
 * linked product and the per-store active limit.
 */
class PromotionBanner extends Model
{
    /** @use HasFactory<PromotionBannerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'disabled_by_admin' => 'boolean',
        ];
    }

    /**
     * Banners shown to buyers: switched on, not blocked by an administrator,
     * and pointing at a product that is itself purchasable (BR-050).
     */
    #[Scope]
    protected function visibleToBuyers(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true)
            ->where($query->qualifyColumn('disabled_by_admin'), false)
            ->whereHas('product', fn (Builder $product) => $product->visibleToBuyers());
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => MediaStorage::url($this->image_path));
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
