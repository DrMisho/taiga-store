<?php

namespace App\Models;

use App\Enums\TaxonomyType;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Taxonomy
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    public static function type(): TaxonomyType
    {
        return TaxonomyType::Tag;
    }

    public function productsQuery(): Builder
    {
        return Product::query()->whereRelation('tags', 'tags.id', $this->getKey());
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
