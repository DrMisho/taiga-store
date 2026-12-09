<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `?page=1&per_page=20` for every paginated API list (max 50 per page, 500 pages).
 */
class PaginationRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Offset pagination reads and discards every skipped row, so very deep
            // pages are refused instead of being allowed to become slow queries.
            'page' => ['nullable', 'integer', 'min:1', 'max:'.config('marketplace.pagination.api_max_page')],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('marketplace.pagination.api_max')],
        ];
    }

    public function perPage(): int
    {
        return (int) $this->validated('per_page', config('marketplace.pagination.api_default'));
    }
}
