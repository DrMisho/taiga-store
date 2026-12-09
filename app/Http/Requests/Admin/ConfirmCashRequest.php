<?php

namespace App\Http\Requests\Admin;

use App\Rules\MoneyAmount;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Manual cash receipt for a subscription request (BR-071).
 */
class ConfirmCashRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'confirmed_amount' => ['required', new MoneyAmount],
            'cash_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function amount(): string
    {
        return Money::normalize($this->validated('confirmed_amount'));
    }
}
