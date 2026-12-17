<?php

namespace App\Http\Requests\Merchant;

use App\Enums\ProductCurrency;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Http\Requests\Concerns\ImageRules;
use App\Rules\MoneyAmount;
use App\Services\ExchangeRateService;
use App\Support\Money;
use App\Support\ProductSpecifications;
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
     * Blank specification rows are dropped, dropdown/custom spec names are
     * resolved, currency switch is normalised, and tag names are split, so
     * the limits apply to what the merchant actually entered.
     */
    protected function prepareForValidation(): void
    {
        $specifications = collect($this->input('specifications', []))
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(function (array $row): array {
                $preset = isset($row['preset']) ? trim((string) $row['preset']) : null;
                $customName = isset($row['custom_name']) ? trim((string) $row['custom_name']) : '';
                $name = $preset !== null
                    ? ($preset === ProductSpecifications::CUSTOM_OPTION ? $customName : $preset)
                    : trim((string) ($row['name'] ?? ''));
                $value = isset($row['value']) ? trim((string) $row['value']) : '';

                return [
                    'preset' => $preset,
                    'custom_name' => $customName,
                    'name' => $name,
                    'value' => $value,
                ];
            })
            ->filter(fn (array $row): bool => $row['name'] !== '' || $row['value'] !== '')
            ->values()
            ->all();

        $tags = collect(preg_split('/[,،\n]+/u', (string) $this->input('tags', '')) ?: [])
            ->map(fn (string $name): string => TaxonomyNormalizer::clean($name))
            ->filter()
            ->unique(fn (string $name): string => TaxonomyNormalizer::normalize($name))
            ->values()
            ->all();

        $currency = filled($this->input('currency'))
            ? strtoupper(trim((string) $this->input('currency')))
            : ($this->boolean('is_usd') ? ProductCurrency::Usd->value : ProductCurrency::Syp->value);

        $this->merge([
            'specifications' => $specifications,
            'tag_names' => $tags,
            'currency' => $currency,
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
            'currency' => ['required', Rule::enum(ProductCurrency::class)],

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
     * Ensure USD prices convert cleanly to a storable SYP DECIMAL(12,2) amount.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['price', 'currency'])) {
                return;
            }

            if ($this->input('currency') === ProductCurrency::Usd->value) {
                $rate = app(ExchangeRateService::class)->usdToSypRate();

                if (! Money::canConvertToPrice($this->input('price'), $rate)) {
                    $validator->errors()->add('price', 'السعر بعد التحويل إلى الليرة السورية يتجاوز الحد الأقصى المسموح به.');
                }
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
            'price', 'currency', 'specifications',
        ]);

        $data['price'] = Money::normalize($data['price']);
        $data['currency'] = ProductCurrency::from($data['currency']);
        $data['specifications'] = $data['specifications'] === []
            ? null
            : array_map(
                fn (array $row): array => ['name' => $row['name'], 'value' => $row['value']],
                $data['specifications'],
            );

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
