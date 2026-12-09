<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Enums\TaxonomyType;
use App\Exceptions\BusinessException;
use App\Models\Taxonomy;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Slug;
use App\Support\TaxonomyNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Global categories and tags (docs/04-CATALOG-PROMOTIONS.md). One service for
 * both: they differ only in the rule guarding deactivation.
 */
class TaxonomyService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Return the entry with this name, creating it if nobody has yet (BR-021).
     * The result's `wasRecentlyCreated` tells the caller which one happened.
     *
     * Race-safe without locks: if two requests insert the same normalized name,
     * the unique index rejects one and it adopts the winner's row. Must be
     * called outside a transaction so that the re-read sees the committed row.
     */
    public function findOrCreate(TaxonomyType $type, string $name, User $creator): Taxonomy
    {
        $name = TaxonomyNormalizer::clean($name);
        $normalized = TaxonomyNormalizer::normalize($name);

        if ($existing = $this->findByNormalizedName($type, $normalized)) {
            return $existing;
        }

        $class = $type->modelClass();

        $taxonomy = new $class;
        $taxonomy->name = $name;
        $taxonomy->normalized_name = $normalized;
        $taxonomy->slug = Slug::unique($name, $type->value);
        $taxonomy->is_active = true;
        $taxonomy->created_by_user_id = $creator->getKey();

        try {
            $taxonomy->save();
        } catch (UniqueConstraintViolationException $exception) {
            return $this->findByNormalizedName($type, $normalized) ?? throw $exception;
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
     * Administrator-only (BR-023).
     */
    public function rename(Taxonomy $taxonomy, string $name, User $admin): void
    {
        $name = TaxonomyNormalizer::clean($name);
        $previous = $taxonomy->name;

        $taxonomy->name = $name;
        $taxonomy->normalized_name = TaxonomyNormalizer::normalize($name);

        try {
            DB::transaction(function () use ($taxonomy, $admin, $previous): void {
                $taxonomy->save();

                $this->audit->record($admin, 'taxonomy.renamed', $taxonomy, ['from' => $previous, 'to' => $taxonomy->name]);
            });
        } catch (UniqueConstraintViolationException) {
            throw BusinessException::invalid('يوجد عنصر آخر بهذا الاسم.', ['name' => ['يوجد عنصر آخر بهذا الاسم.']]);
        }
    }

    /**
     * Administrator-only. A category that still classifies active products
     * cannot be deactivated (BR-024); a tag always can.
     */
    public function setActive(Taxonomy $taxonomy, bool $active, User $admin): void
    {
        DB::transaction(function () use ($taxonomy, $active, $admin): void {
            // Exclusive lock: ProductService takes a shared lock on the category
            // while saving, so a product cannot slip in during deactivation.
            $taxonomy = $taxonomy->newQuery()->lockForUpdate()->findOrFail($taxonomy->getKey());

            if (! $active && $taxonomy::type() === TaxonomyType::Category && $this->hasActiveProducts($taxonomy)) {
                throw BusinessException::conflict(
                    'لا يمكن تعطيل تصنيف مرتبط بمنتجات متاحة. انقل المنتجات إلى تصنيف آخر أولًا.',
                    'CATEGORY_IN_USE',
                );
            }

            $taxonomy->is_active = $active;
            $taxonomy->save();

            $this->audit->record($admin, $active ? 'taxonomy.activated' : 'taxonomy.deactivated', $taxonomy);
        });
    }

    private function findByNormalizedName(TaxonomyType $type, string $normalized): ?Taxonomy
    {
        return $type->modelClass()::query()->where('normalized_name', $normalized)->first();
    }

    private function hasActiveProducts(Taxonomy $taxonomy): bool
    {
        return $taxonomy->productsQuery()->where('status', ProductStatus::Active)->exists();
    }
}
