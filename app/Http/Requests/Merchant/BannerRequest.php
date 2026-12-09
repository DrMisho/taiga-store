<?php

namespace App\Http\Requests\Merchant;

use App\Http\Requests\Concerns\ImageRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A banner is an image plus one of the merchant's own products. There is no
 * link field: external redirects are not part of the MVP (BR-051).
 */
class BannerRequest extends FormRequest
{
    use ImageRules;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Ownership of the product is enforced by PromotionBannerService.
            'product_id' => ['required', 'integer', 'min:1'],
            'image' => $this->imageRules(required: true),
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
