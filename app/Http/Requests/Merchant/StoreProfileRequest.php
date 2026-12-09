<?php

namespace App\Http\Requests\Merchant;

use App\Http\Requests\Concerns\ImageRules;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The store's public profile. The same fields are filled in on the opening
 * application (M-W02) and edited later on "My store" (M-W04).
 */
class StoreProfileRequest extends FormRequest
{
    use ImageRules;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'phone' => ['required', 'string', new PhoneNumber],
            'governorate_id' => ['required', 'integer', Rule::exists('governorates', 'id')->where('is_active', true)],
            'city' => ['required', 'string', 'max:80'],
            'address_line' => ['required', 'string', 'max:255'],
            'logo' => $this->imageRules(),
        ];
    }

    /**
     * @return array{name: string, description: string|null, phone: string, governorate_id: int, city: string, address_line: string}
     */
    public function profile(): array
    {
        return $this->safe()->except('logo');
    }
}
