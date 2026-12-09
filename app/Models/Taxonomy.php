<?php

namespace App\Models;

use App\Enums\TaxonomyType;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Base for the two global catalogues (categories and tags). They share the
 * same columns and rules, so everything except the product relation lives here.
 *
 * Names are written only by TaxonomyService, which also maintains
 * normalized_name and slug; nothing is mass assignable.
 *
 * @property int $id
 * @property string $name
 * @property string $normalized_name
 * @property string $slug
 * @property bool $is_active
 */
abstract class Taxonomy extends Model
{
    use Searchable;

    abstract public static function type(): TaxonomyType;

    /**
     * Products currently using this entry.
     *
     * @return Builder<Product>
     */
    abstract public function productsQuery(): Builder;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
