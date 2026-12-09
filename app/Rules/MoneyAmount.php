<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A positive decimal amount with at most two decimals that fits DECIMAL(12,2).
 * Floats are rejected on purpose: amounts travel as strings.
 */
class MoneyAmount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Money::isValid($value) || ! Money::isPositive($value)) {
            $fail('قيمة :attribute يجب أن تكون مبلغًا موجبًا بخانتين عشريتين كحد أقصى.');
        }
    }
}
