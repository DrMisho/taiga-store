<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\PromotionBanner;
use App\Models\Store;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Promotion banners (BR-050, BR-051).
 *
 * Every change to a store's active banners first locks the store row. That
 * makes "count active, then activate" atomic, so two simultaneous requests
 * can never push a store past the limit.
 */
class PromotionBannerService
{
    public function __construct(
        private readonly MediaStorage $media,
        private readonly AuditLogger $audit,
    ) {}

    public function create(Store $store, Product $product, UploadedFile $image, bool $active = true): PromotionBanner
    {
        $store->ensureCanSell();
        $this->ensureProductBelongsToStore($product, $store);

        $path = $this->media->store($image, "stores/{$store->getKey()}/banners");

        try {
            return DB::transaction(function () use ($store, $product, $path, $active): PromotionBanner {
                $this->lockStore($store);

                if ($active) {
                    $this->ensureActiveSlotAvailable($store);
                }

                $banner = new PromotionBanner;
                $banner->store_id = $store->getKey();
                $banner->product_id = $product->getKey();
                $banner->image_path = $path;
                $banner->is_active = $active;
                $banner->save();

                return $banner;
            });
        } catch (Throwable $exception) {
            $this->media->delete($path);

            throw $exception;
        }
    }

    public function setActive(PromotionBanner $banner, bool $active): void
    {
        $banner->store->ensureCanSell();

        DB::transaction(function () use ($banner, $active): void {
            $this->lockStore($banner->store);

            $banner = PromotionBanner::query()->lockForUpdate()->findOrFail($banner->getKey());

            if ($active && $banner->disabled_by_admin) {
                throw BusinessException::forbidden('عطّلت الإدارة هذا البانر، ولا يمكن إعادة تفعيله قبل مراجعتها.', 'BANNER_DISABLED_BY_ADMIN');
            }

            if ($active && ! $banner->is_active) {
                $this->ensureActiveSlotAvailable($banner->store);
            }

            $banner->is_active = $active;
            $banner->save();
        });
    }

    public function delete(PromotionBanner $banner): void
    {
        $banner->store->ensureCanSell();

        DB::transaction(function () use ($banner): void {
            $this->media->deleteAfterCommit($banner->image_path);
            $banner->delete();
        });
    }

    /**
     * Administrator takes a banner down. The flag keeps the merchant from
     * switching it back on until the administrator allows it again.
     */
    public function disableByAdmin(PromotionBanner $banner, User $admin): void
    {
        DB::transaction(function () use ($banner, $admin): void {
            $banner->is_active = false;
            $banner->disabled_by_admin = true;
            $banner->save();

            $this->audit->record($admin, 'banner.disabled', $banner, ['store_id' => $banner->store_id]);
        });
    }

    /**
     * Lift the block. The banner stays off; re-activating it is the merchant's
     * decision and goes through the normal limit check.
     */
    public function allowByAdmin(PromotionBanner $banner, User $admin): void
    {
        DB::transaction(function () use ($banner, $admin): void {
            $banner->disabled_by_admin = false;
            $banner->save();

            $this->audit->record($admin, 'banner.allowed', $banner, ['store_id' => $banner->store_id]);
        });
    }

    private function lockStore(Store $store): void
    {
        Store::query()->lockForUpdate()->findOrFail($store->getKey());
    }

    private function ensureProductBelongsToStore(Product $product, Store $store): void
    {
        if ($product->store_id !== $store->getKey()) {
            throw BusinessException::forbidden('لا يمكن إنشاء بانر لمنتج لا يتبع متجرك.');
        }
    }

    private function ensureActiveSlotAvailable(Store $store): void
    {
        $limit = config('marketplace.limits.active_banners_per_store');

        if ($store->banners()->where('is_active', true)->count() >= $limit) {
            throw BusinessException::conflict("الحد الأقصى هو {$limit} بانرات نشطة لكل متجر.", 'BANNER_LIMIT_REACHED');
        }
    }
}
