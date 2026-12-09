<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The written reason that accompanies an administrative decision: rejecting
 * an application (required) or suspending a store or a user (optional).
 */
class ReasonRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => [$this->routeIs('admin.applications.reject') ? 'required' : 'nullable', 'string', 'min:5', 'max:500'],
        ];
    }

    public function reason(): ?string
    {
        return $this->validated('reason');
    }
}
