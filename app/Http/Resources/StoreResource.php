<?php

namespace App\Http\Resources;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public face of a store: business contact details only. Owner account data
 * is never part of this resource.
 *
 * @mixin Store
 */
class StoreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->whenHas('slug'),
            'description' => $this->whenHas('description'),
            'logo_url' => $this->whenHas('logo_path', fn () => $this->logo_url),
            'phone' => $this->whenHas('phone'),
            'governorate_id' => $this->whenHas('governorate_id'),
            'governorate' => GovernorateResource::make($this->whenLoaded('governorate')),
            'city' => $this->whenHas('city'),
            'address_line' => $this->whenHas('address_line'),
        ];
    }
}
