<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Support\MediaStorage;
use App\Support\Slug;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Merchant product management (docs/04-CATALOG-PROMOTIONS.md, section 3).
 *
 * The owning store always comes from the caller's authenticated context, never
 * from request data. Files are written before the transaction and removed
 * again if it fails; replaced files are removed only after it commits.
 */
class ProductService
{
    public function __construct(private readonly MediaStorage $media) {}

    /**
     * @param  array<string, mixed>  $data  Validated product fields plus optional `tags`.
     * @param  list<UploadedFile>  $gallery
     */
    public function create(Store $store, array $data, UploadedFile $mainImage, array $gallery = []): Product
    {
        $store->ensureCanSell();

        return $this->withUploads($store, $mainImage, $gallery, function (?string $mainPath, array $galleryPaths) use ($store, $data): Product {
            $this->lockActiveCategory($data['category_id']);

            $product = new Product(Arr::except($data, 'tags'));
            $product->store_id = $store->getKey();
            $product->slug = Slug::unique($data['title'], 'product');
            $product->main_image_path = $mainPath;
            $product->save();

            $product->tags()->sync($data['tags'] ?? []);
            $this->appendGallery($product, $galleryPaths);

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated product fields plus optional `tags`.
     * @param  list<UploadedFile>  $gallery  New gallery images to append.
     * @param  list<int>  $removeImageIds  Existing gallery images to delete.
     */
    public function update(
        Product $product,
        array $data,
        ?UploadedFile $mainImage = null,
        array $gallery = [],
        array $removeImageIds = [],
    ): Product {
        $product->store->ensureCanSell();

        return $this->withUploads($product->store, $mainImage, $gallery, function (?string $mainPath, array $galleryPaths) use ($product, $data, $removeImageIds): Product {
            // Serialises concurrent edits so the gallery limit cannot be exceeded.
            $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            $this->lockActiveCategory($data['category_id']);

            $product->fill(Arr::except($data, 'tags'));

            if ($mainPath !== null) {
                $this->media->deleteAfterCommit($product->main_image_path);
                $product->main_image_path = $mainPath;
            }

            $product->save();
            $product->tags()->sync($data['tags'] ?? []);

            $this->removeGalleryImages($product, $removeImageIds);
            $this->appendGallery($product, $galleryPaths);

            return $product;
        });
    }

    /**
     * Soft delete: order snapshots keep referring to the product (BR-012).
     * Its SKU is released and its banners are removed with it.
     */
    public function delete(Product $product): void
    {
        $product->store->ensureCanSell();

        DB::transaction(function () use ($product): void {
            $product->banners->each(function ($banner): void {
                $this->media->deleteAfterCommit($banner->image_path);
                $banner->delete();
            });

            $product->sku = null;
            $product->save();
            $product->delete();
        });
    }

    /**
     * Store the uploads, run the database work in a transaction, and undo the
     * uploads if anything fails.
     *
     * @template TReturn
     *
     * @param  list<UploadedFile>  $gallery
     * @param  callable(?string, list<string>): TReturn  $work
     * @return TReturn
     */
    private function withUploads(Store $store, ?UploadedFile $mainImage, array $gallery, callable $work): mixed
    {
        $directory = "stores/{$store->getKey()}/products";
        $stored = [];

        try {
            $mainPath = $mainImage ? $stored[] = $this->media->store($mainImage, $directory) : null;
            $galleryPaths = [];

            foreach ($gallery as $image) {
                $galleryPaths[] = $stored[] = $this->media->store($image, $directory);
            }

            return DB::transaction(fn () => $work($mainPath, $galleryPaths));
        } catch (Throwable $exception) {
            $this->media->delete(...$stored);

            throw $exception instanceof UniqueConstraintViolationException
                ? BusinessException::invalid('رمز المنتج (SKU) مستخدم لمنتج آخر في متجرك.', ['sku' => ['رمز المنتج (SKU) مستخدم لمنتج آخر في متجرك.']])
                : $exception;
        }
    }

    /**
     * A shared lock on the category row blocks a concurrent deactivation
     * (TaxonomyService::setActive) until this product is saved.
     */
    private function lockActiveCategory(int|string $categoryId): void
    {
        $category = Category::query()->sharedLock()->find($categoryId);

        if ($category === null || ! $category->is_active) {
            throw BusinessException::invalid('التصنيف المحدد غير متاح.', ['category_id' => ['التصنيف المحدد غير متاح.']]);
        }
    }

    /**
     * @param  list<string>  $paths
     */
    private function appendGallery(Product $product, array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $limit = config('marketplace.limits.product_gallery');
        $existing = $product->images()->count();

        if ($existing + count($paths) > $limit) {
            $message = "الحد الأقصى لصور المعرض هو {$limit} صور.";

            throw BusinessException::invalid($message, ['gallery' => [$message]]);
        }

        $nextOrder = (int) $product->images()->max('sort_order') + 1;

        foreach ($paths as $offset => $path) {
            $image = new ProductImage;
            $image->product_id = $product->getKey();
            $image->path = $path;
            $image->sort_order = $nextOrder + $offset;
            $image->save();
        }
    }

    /**
     * @param  list<int>  $imageIds
     */
    private function removeGalleryImages(Product $product, array $imageIds): void
    {
        if ($imageIds === []) {
            return;
        }

        // Scoped through the product, so another product's image ids are ignored.
        $product->images()->whereKey($imageIds)->get()->each(function (ProductImage $image): void {
            $this->media->deleteAfterCommit($image->path);
            $image->delete();
        });
    }
}
