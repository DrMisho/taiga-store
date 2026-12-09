<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\AccountRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use AccountRules;

    /**
     * The API accepts a partial update (PATCH); the portal form sends all fields.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = $this->profileRules($this->user());

        return $this->is('api/*')
            ? array_map(fn (array $fieldRules): array => ['sometimes', ...$fieldRules], $rules)
            : $rules;
    }
}
