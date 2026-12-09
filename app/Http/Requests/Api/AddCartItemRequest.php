<?php

namespace App\Http\Requests\Api;

class AddCartItemRequest extends UpdateCartItemRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            ...parent::rules(),
        ];
    }
}
