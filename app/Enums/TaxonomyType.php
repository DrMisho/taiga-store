<?php

namespace App\Enums;

use App\Models\Category;
use App\Models\Tag;
use App\Models\Taxonomy;

/**
 * Categories and tags share one schema, one service, one controller and one
 * set of views. This enum is the route parameter that selects between them.
 */
enum TaxonomyType: string
{
    case Category = 'categories';
    case Tag = 'tags';

    /**
     * @return class-string<Taxonomy>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Category => Category::class,
            self::Tag => Tag::class,
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Category => 'تصنيف',
            self::Tag => 'وسم',
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Category => 'التصنيفات',
            self::Tag => 'الوسوم',
        };
    }

    public function find(int|string $id): Taxonomy
    {
        return $this->modelClass()::query()->findOrFail($id);
    }
}
