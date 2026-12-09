<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use App\Rules\PhoneNumber;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Field rules for user accounts, shared by registration and profile forms of
 * the API and both portals.
 */
trait AccountRules
{
    /**
     * Emails are compared case-insensitively everywhere, so they are
     * normalised before any rule (or the rate limiter key) sees them.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function profileRules(?User $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($ignore)],
            'phone' => ['required', 'string', new PhoneNumber],
        ];
    }

    /**
     * @return list<mixed>
     */
    protected function newPasswordRules(): array
    {
        // 72 bytes is the bcrypt input limit; 64 characters keeps well inside it.
        return ['required', 'string', 'max:64', 'confirmed', Password::defaults()];
    }
}
