<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Slug
{
    /**
     * A URL slug with a random suffix. The suffix makes collisions practically
     * impossible without a read-then-write uniqueness check (which would race);
     * the unique index on the target table remains the final arbiter.
     */
    public static function unique(string $source, string $fallback = 'item'): string
    {
        $base = Str::slug(Str::limit($source, 60, '')) ?: $fallback;

        return $base.'-'.Str::lower(Str::random(6));
    }
}
