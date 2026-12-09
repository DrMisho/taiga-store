<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A requested status change. Whether it is allowed for this order and this
 * actor is decided by OrderTransitionService, never here.
 */
class OrderTransitionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            // An administrator's intervention is exceptional and must be justified.
            'note' => [$this->user()->isAdmin() ? 'required' : 'nullable', 'string', 'min:3', 'max:500'],
        ];
    }

    public function status(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }
}
