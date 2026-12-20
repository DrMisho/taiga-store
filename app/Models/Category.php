<?php

namespace App\Models;

use App\Enums\TaxonomyType;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $parent_id
 */
class Category extends Taxonomy
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public static function type(): TaxonomyType
    {
        return TaxonomyType::Category;
    }

    #[Scope]
    protected function roots(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('parent_id'));
    }

    #[Scope]
    protected function childrenOnly(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('parent_id'));
    }

    public function isParent(): bool
    {
        return $this->parent_id === null;
    }

    public function isChild(): bool
    {
        return $this->parent_id !== null;
    }

    public function fullLabel(): string
    {
        if ($this->relationLoaded('parent') && $this->parent !== null) {
            return "{$this->parent->name} › {$this->name}";
        }

        return $this->name;
    }

    public function productsQuery(): Builder
    {
        return Product::query()->where('category_id', $this->getKey());
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function activeChildren(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('id');
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
