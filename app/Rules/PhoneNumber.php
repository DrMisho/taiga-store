<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone number as the platform stores it: 7 to 15 digits with an optional
 * leading "+". Used for accounts, stores and the platform support line.
 */
class PhoneNumber implements ValidationRule
{
    private const PATTERN = '/^\+?[0-9]{7,15}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('يجب أن يتكوّن :attribute من 7 إلى 15 رقمًا، ويمكن أن يبدأ بعلامة +.');
        }
    }
}
