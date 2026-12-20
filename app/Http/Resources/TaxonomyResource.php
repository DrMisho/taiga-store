<?php

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\Taxonomy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category (with optional parent_id and nested children) or a tag.
 *
 * @mixin Taxonomy
 */
class TaxonomyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
        ];

        if ($this->resource instanceof Category) {
            $data['parent_id'] = $this->parent_id;
            $data['children'] = self::collection($this->whenLoaded('activeChildren'));
        }

        return $data;
    }
}
