<?php

namespace App\Http\Requests\Admin;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The only editable platform setting in the MVP is the support phone (A-W13).
 */
class SettingRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'platform_support_phone' => ['required', 'string', new PhoneNumber],
        ];
    }
}
