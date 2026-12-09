<?php

namespace App\Models;

use App\Enums\TaxonomyType;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Taxonomy
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public static function type(): TaxonomyType
    {
        return TaxonomyType::Category;
    }

    public function productsQuery(): Builder
    {
        return Product::query()->where('category_id', $this->getKey());
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
