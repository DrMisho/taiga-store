<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\AccountRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordRequest extends FormRequest
{
    use AccountRules;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Checked against the authenticated account whatever guard is in
            // use (session in the portals, Sanctum token in the API).
            'current_password' => ['required', 'string', function (string $attribute, mixed $value, callable $fail): void {
                if (! Hash::check((string) $value, $this->user()->password)) {
                    $fail(__('validation.current_password'));
                }
            }],
            'password' => [...$this->newPasswordRules(), 'different:current_password'],
        ];
    }
}
