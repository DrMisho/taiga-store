<?php

namespace App\Http\Requests\Admin;

use App\Rules\MoneyAmount;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class PlanPriceRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'price' => ['required', new MoneyAmount],
        ];
    }

    public function price(): string
    {
        return Money::normalize($this->validated('price'));
    }
}
