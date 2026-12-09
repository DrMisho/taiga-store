<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\AccountRules;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use AccountRules;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:64'],
            // Names the Sanctum token so a buyer can recognise their devices.
            'device_name' => [$this->is('api/*') ? 'required' : 'exclude', 'string', 'max:100'],
        ];
    }
}
