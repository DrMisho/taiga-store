<?php

namespace App\Http\Requests\Api;

use App\Rules\MoneyAmount;
use App\Services\CheckoutService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * There is deliberately no price, total, store or buyer field here: all of
 * them are derived on the server (docs/10-SECURITY.md, "Checkout safety").
 */
class CheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $maxLines = config('marketplace.limits.checkout_lines');

        $rules = [
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'source' => ['required', Rule::in([CheckoutService::SOURCE_CART, CheckoutService::SOURCE_DIRECT])],
            'buyer_note' => ['nullable', 'string', 'max:500'],
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')->where('is_active', true)],
            // The prices the buyer saw: compared with the database, never used to charge.
            'expected_prices' => ['required', 'array', 'min:1', "max:{$maxLines}"],
            'expected_prices.*.product_id' => ['required', 'integer', 'min:1', 'distinct'],
            'expected_prices.*.unit_price' => ['required', new MoneyAmount],
        ];

        // A cart checkout takes its lines from the server-side cart only.
        if ($this->input('source') === CheckoutService::SOURCE_DIRECT) {
            $rules += [
                'items' => ['required', 'array', 'min:1', "max:{$maxLines}"],
                'items.*.product_id' => ['required', 'integer', 'min:1', 'distinct'],
                'items.*.quantity' => ['required', 'integer', 'between:1,'.config('marketplace.limits.cart_quantity')],
            ];
        }

        return $rules;
    }

    public function idempotencyKey(): string
    {
        return $this->validated('idempotency_key');
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->safe()->except('idempotency_key');
    }
}
