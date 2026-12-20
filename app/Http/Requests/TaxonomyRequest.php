<?php

namespace App\Http\Requests;

use App\Enums\TaxonomyType;
use App\Support\TaxonomyNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Name (and optional parent_id for categories) of a global category or tag.
 * Uniqueness is decided on the normalised name by TaxonomyService (BR-022).
 */
class TaxonomyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        if (is_string($this->input('name'))) {
            $updates['name'] = TaxonomyNormalizer::clean($this->input('name'));
        }

        if ($this->has('parent_id') && $this->input('parent_id') === '') {
            $updates['parent_id'] = null;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ];

        $type = $this->route('type');
        $isCategory = $type === TaxonomyType::Category || $type === TaxonomyType::Category->value;

        if ($isCategory) {
            $parentRule = Rule::exists('categories', 'id')->whereNull('parent_id');

            if (! $this->user()?->isAdmin()) {
                $parentRule = $parentRule->where('is_active', true);
            }

            $rules['parent_id'] = ['nullable', 'integer', $parentRule];
        }

        return $rules;
    }

    public function parentId(): ?int
    {
        $parentId = $this->validated('parent_id');

        return $parentId !== null ? (int) $parentId : null;
    }
}
