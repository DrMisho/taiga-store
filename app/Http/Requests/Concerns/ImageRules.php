<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * One definition of an acceptable upload (docs/10-SECURITY.md): a real
 * jpg/png/webp image, detected from the file content rather than its name,
 * within the size and dimension limits.
 */
trait ImageRules
{
    /**
     * @return list<mixed>
     */
    protected function imageRules(bool $required = false): array
    {
        $maxDimension = config('marketplace.limits.image_dimension');

        return [
            $required ? 'required' : 'nullable',
            File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(config('marketplace.limits.image_kilobytes')),
            Rule::dimensions()->minWidth(50)->minHeight(50)->maxWidth($maxDimension)->maxHeight($maxDimension),
        ];
    }
}
