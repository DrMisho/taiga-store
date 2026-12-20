<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Enums\TaxonomyType;
use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Taxonomy;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Slug;
use App\Support\TaxonomyNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Global categories (two-level parent/child hierarchy) and tags
 * (docs/04-CATALOG-PROMOTIONS.md). One service for both: they differ only in
 * category hierarchy rules and the rule guarding deactivation.
 */
class TaxonomyService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Return the entry with this name (and parent for categories), creating it
     * if nobody has yet (BR-021). The result's `wasRecentlyCreated` tells the
     * caller which one happened.
     *
     * Race-safe without locks: if two requests insert the same normalized name,
     * the unique index rejects one and it adopts the winner's row. Must be
     * called outside a transaction so that the re-read sees the committed row.
     */
    public function findOrCreate(TaxonomyType $type, string $name, User $creator, ?int $parentId = null): Taxonomy
    {
        $name = TaxonomyNormalizer::clean($name);
        $normalized = TaxonomyNormalizer::normalize($name);
        $resolvedParentId = $type === TaxonomyType::Category ? $this->validateParentId($parentId, null, requireActive: ! $creator->isAdmin()) : null;

        if ($existing = $this->findByNormalizedName($type, $normalized, $resolvedParentId)) {
            return $existing;
        }

        $class = $type->modelClass();

        $taxonomy = new $class;
        $taxonomy->name = $name;
        $taxonomy->normalized_name = $normalized;
        $taxonomy->slug = Slug::unique($name, $type->value);
        $taxonomy->is_active = true;
        $taxonomy->created_by_user_id = $creator->getKey();

        if ($taxonomy instanceof Category) {
            $taxonomy->parent_id = $resolvedParentId;
        }

        try {
            $taxonomy->save();
        } catch (UniqueConstraintViolationException $exception) {
            return $this->findByNormalizedName($type, $normalized, $resolvedParentId) ?? throw $exception;
        }

        return $taxonomy;
    }

    /**
     * Turn the tag names typed on the product form into tag ids, creating the
     * ones that do not exist yet. Call before the product transaction starts.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    public function resolveTags(array $names, User $creator): array
    {
        return collect($names)
            ->map(function (string $name) use ($creator): int {
                $tag = $this->findOrCreate(TaxonomyType::Tag, $name, $creator);

                if (! $tag->is_active) {
                    $message = "الوسم «{$tag->name}» معطّل من قبل الإدارة ولا يمكن استخدامه.";

                    throw BusinessException::invalid($message, ['tags' => [$message]]);
                }

                return $tag->getKey();
            })
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Administrator-only (BR-023). For categories, may also update `parent_id`
     * while preserving the two-level hierarchy invariant.
     */
    public function rename(Taxonomy $taxonomy, string $name, User $admin, ?int $parentId = null, bool $updateParent = false): void
    {
        $name = TaxonomyNormalizer::clean($name);
        $normalized = TaxonomyNormalizer::normalize($name);
        $previous = $taxonomy->name;
        $previousParentId = $taxonomy instanceof Category ? $taxonomy->parent_id : null;

        $targetParentId = $previousParentId;

        if ($taxonomy instanceof Category && $updateParent) {
            $targetParentId = $this->validateParentId($parentId, $taxonomy, requireActive: false);
        }

        // Application-level duplicate check is essential when parent_id is NULL
        // because SQL unique indexes allow multiple NULL values.
        $duplicate = $this->findByNormalizedName($taxonomy::type(), $normalized, $targetParentId);

        if ($duplicate !== null && $duplicate->getKey() !== $taxonomy->getKey()) {
            throw BusinessException::invalid('يوجد عنصر آخر بهذا الاسم في نفس المستوى.', ['name' => ['يوجد عنصر آخر بهذا الاسم في نفس المستوى.']]);
        }

        $taxonomy->name = $name;
        $taxonomy->normalized_name = $normalized;

        if ($taxonomy instanceof Category && $updateParent) {
            $taxonomy->parent_id = $targetParentId;
        }

        try {
            DB::transaction(function () use ($taxonomy, $admin, $previous, $previousParentId, $targetParentId): void {
                $taxonomy->save();

                $context = ['from' => $previous, 'to' => $taxonomy->name];

                if ($taxonomy instanceof Category && $previousParentId !== $targetParentId) {
                    $context['parent_from'] = $previousParentId;
                    $context['parent_to'] = $targetParentId;
                }

                $this->audit->record($admin, 'taxonomy.renamed', $taxonomy, $context);
            });
        } catch (UniqueConstraintViolationException) {
            throw BusinessException::invalid('يوجد عنصر آخر بهذا الاسم في نفس المستوى.', ['name' => ['يوجد عنصر آخر بهذا الاسم في نفس المستوى.']]);
        }
    }

    /**
     * Administrator-only. A category that still classifies active products
     * (or has active subcategories) cannot be deactivated (BR-024); a tag always can.
     */
    public function setActive(Taxonomy $taxonomy, bool $active, User $admin): void
    {
        DB::transaction(function () use ($taxonomy, $active, $admin): void {
            // Exclusive lock: ProductService takes a shared lock on the category
            // while saving, so a product cannot slip in during deactivation.
            $taxonomy = $taxonomy->newQuery()->lockForUpdate()->findOrFail($taxonomy->getKey());

            if (! $active && $taxonomy instanceof Category) {
                if ($this->hasActiveProducts($taxonomy)) {
                    throw BusinessException::conflict(
                        'لا يمكن تعطيل تصنيف مرتبط بمنتجات متاحة. انقل المنتجات إلى تصنيف آخر أولًا.',
                        'CATEGORY_IN_USE',
                    );
                }

                if ($taxonomy->activeChildren()->exists()) {
                    throw BusinessException::conflict(
                        'لا يمكن تعطيل تصنيف أساسي يحتوي على تصنيفات فرعية مفعّلة. عطّل التصنيفات الفرعية أولًا.',
                        'CATEGORY_HAS_ACTIVE_CHILDREN',
                    );
                }
            }

            $taxonomy->is_active = $active;
            $taxonomy->save();

            $this->audit->record($admin, $active ? 'taxonomy.activated' : 'taxonomy.deactivated', $taxonomy);
        });
    }

    private function findByNormalizedName(TaxonomyType $type, string $normalized, ?int $parentId = null): ?Taxonomy
    {
        $query = $type->modelClass()::query()->where('normalized_name', $normalized);

        if ($type === TaxonomyType::Category) {
            $parentId === null
                ? $query->whereNull('parent_id')
                : $query->where('parent_id', $parentId);
        }

        return $query->first();
    }

    private function validateParentId(?int $parentId, ?Category $category, bool $requireActive): ?int
    {
        if ($parentId === null) {
            return null;
        }

        if ($category !== null && $parentId === $category->getKey()) {
            throw BusinessException::invalid(
                'لا يمكن جعل التصنيف أبًا لنفسه.',
                ['parent_id' => ['لا يمكن جعل التصنيف أبًا لنفسه.']],
            );
        }

        if ($category !== null && $category->children()->exists()) {
            throw BusinessException::invalid(
                'لا يمكن تحويل تصنيف أساسي يحتوي على تصنيفات فرعية إلى تصنيف فرعي.',
                ['parent_id' => ['لا يمكن تحويل تصنيف أساسي يحتوي على تصنيفات فرعية إلى تصنيف فرعي.']],
            );
        }

        $parent = Category::query()->find($parentId);

        if ($parent === null || $parent->parent_id !== null || ($requireActive && ! $parent->is_active)) {
            throw BusinessException::invalid(
                'التصنيف الأساسي المختار غير صالح أو غير متاح.',
                ['parent_id' => ['التصنيف الأساسي المختار غير صالح أو غير متاح.']],
            );
        }

        return $parent->getKey();
    }

    private function hasActiveProducts(Taxonomy $taxonomy): bool
    {
        return $taxonomy->productsQuery()->where('status', ProductStatus::Active)->exists();
    }
}
