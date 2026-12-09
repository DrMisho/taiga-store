<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Text search scopes shared by the listing screens.
 */
trait Searchable
{
    /**
     * Index-friendly "starts with" search across several indexed columns.
     * Use this on tables that grow without bound (users, orders).
     *
     * @param  list<string>  $columns
     */
    #[Scope]
    protected function searchPrefix(Builder $query, ?string $term, array $columns): void
    {
        $this->applyLike($query, $term, $columns, '%s%%');
    }

    /**
     * "Contains" search. It cannot use an index, so only call it on sets that
     * are already narrowed to a small size (for example one store's products).
     *
     * @param  list<string>  $columns
     */
    #[Scope]
    protected function searchContains(Builder $query, ?string $term, array $columns): void
    {
        $this->applyLike($query, $term, $columns, '%%%s%%');
    }

    /**
     * @param  list<string>  $columns
     */
    private function applyLike(Builder $query, ?string $term, array $columns, string $format): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $pattern = sprintf($format, addcslashes($term, '%_\\'));

        $query->where(function (Builder $nested) use ($columns, $pattern): void {
            foreach ($columns as $column) {
                $nested->orWhere($nested->qualifyColumn($column), 'like', $pattern);
            }
        });
    }
}
