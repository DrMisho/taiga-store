<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\AccountRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Self-registration of a buyer (API) or a merchant (portal). There is no
 * `role` field: the endpoint decides the role.
 */
class RegisterRequest extends FormRequest
{
    use AccountRules;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'password' => $this->newPasswordRules(),
            // Optional label for the buyer's first Sanctum token.
            'device_name' => [$this->is('api/*') ? 'nullable' : 'exclude', 'string', 'max:100'],
        ];
    }
}
