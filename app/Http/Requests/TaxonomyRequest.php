<?php

namespace App\Http\Requests;

use App\Support\TaxonomyNormalizer;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Name of a global category or tag. Uniqueness is decided on the normalised
 * name by TaxonomyService, not by a validation rule (BR-022).
 */
class TaxonomyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => TaxonomyNormalizer::clean($this->input('name'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ];
    }
}
