<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\AccountRules;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    use AccountRules;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:190'],
            'token' => ['required', 'string', 'max:255'],
            'password' => $this->newPasswordRules(),
        ];
    }
}
