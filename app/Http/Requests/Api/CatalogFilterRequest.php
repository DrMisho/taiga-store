<?php

namespace App\Http\Requests\Api;

use App\Enums\ProductType;
use App\Services\CatalogService;
use Illuminate\Validation\Rule;

/**
 * Query string of the public product and store lists.
 */
class CatalogFilterRequest extends PaginationRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'tag_id' => ['nullable', 'integer', 'min:1'],
            'governorate_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::enum(ProductType::class)],
            'on_sale' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(CatalogService::SORTS)],
        ];
    }
}
