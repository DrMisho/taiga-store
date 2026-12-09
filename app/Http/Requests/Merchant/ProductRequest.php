<?php

namespace App\Http\Requests\Merchant;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Http\Requests\Concerns\ImageRules;
use App\Rules\MoneyAmount;
use App\Support\Money;
use App\Support\TaxonomyNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Product create/update (docs/04-CATALOG-PROMOTIONS.md, section 3). There is
 * no `store_id` field: the store is always the signed-in merchant's own.
 */
class ProductRequest extends FormRequest
{
    use ImageRules;

    /**
     * Blank specification rows are dropped and tag names are split, so the
     * limits apply to what the merchant actually entered.
     */
    protected function prepareForValidation(): void
    {
        $specifications = collect($this->input('specifications', []))
            ->filter(fn (mixed $row): bool => is_array($row) && (filled($row['name'] ?? null) || filled($row['value'] ?? null)))
            ->map(fn (array $row): array => ['name' => $row['name'] ?? null, 'value' => $row['value'] ?? null])
            ->values()
            ->all();

        $tags = collect(preg_split('/[,،\n]+/u', (string) $this->input('tags', '')) ?: [])
            ->map(fn (string $name): string => TaxonomyNormalizer::clean($name))
            ->filter()
            ->unique(fn (string $name): string => TaxonomyNormalizer::normalize($name))
            ->values()
            ->all();

        $this->merge([
            'specifications' => $specifications,
            'tag_names' => $tags,
            'sale_price' => filled($this->input('sale_price')) ? $this->input('sale_price') : null,
            'sku' => filled($this->input('sku')) ? trim((string) $this->input('sku')) : null,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $limits = config('marketplace.limits');

        return [
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'sku' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'short_description' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:10000'],
            'price' => ['required', new MoneyAmount],
            'sale_price' => ['nullable', new MoneyAmount],

            // A product always has exactly one main image: required when creating.
            'main_image' => $this->imageRules(required: $this->isMethod('POST')),
            'gallery' => ['nullable', 'array', "max:{$limits['product_gallery']}"],
            'gallery.*' => $this->imageRules(required: true),
            'remove_images' => ['nullable', 'array', 'max:20'],
            'remove_images.*' => ['integer', 'min:1'],

            'specifications' => ['array', "max:{$limits['product_specifications']}"],
            'specifications.*.name' => ['required', 'string', 'max:80'],
            'specifications.*.value' => ['required', 'string', 'max:255'],

            'tag_names' => ['array', "max:{$limits['product_tags']}"],
            'tag_names.*' => ['string', 'min:2', 'max:80'],
        ];
    }

    /**
     * BR-025: a sale price must be lower than the regular price.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $price = $this->input('price');
            $salePrice = $this->input('sale_price');

            if ($validator->errors()->hasAny(['price', 'sale_price']) || $salePrice === null) {
                return;
            }

            if (Money::toMinor($salePrice) >= Money::toMinor($price)) {
                $validator->errors()->add('sale_price', 'سعر العرض يجب أن يكون أقل من السعر الأساسي.');
            }
        }];
    }

    /**
     * The product's own columns, ready for ProductService.
     *
     * @return array<string, mixed>
     */
    public function productData(): array
    {
        $data = $this->safe()->only([
            'title', 'sku', 'type', 'status', 'category_id', 'short_description', 'description',
            'price', 'sale_price', 'specifications',
        ]);

        $data['price'] = Money::normalize($data['price']);
        $data['sale_price'] = $data['sale_price'] === null ? null : Money::normalize($data['sale_price']);
        $data['specifications'] = $data['specifications'] === [] ? null : $data['specifications'];

        return $data;
    }

    /**
     * @return list<string>
     */
    public function tagNames(): array
    {
        return $this->validated('tag_names', []);
    }

    /**
     * @return list<int>
     */
    public function removedImageIds(): array
    {
        return array_map(intval(...), $this->validated('remove_images', []));
    }
}
