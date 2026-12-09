<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $reason = $this->product->unavailabilityReason();

        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            // Current price: what the app must echo back in `expected_prices`.
            'unit_price' => $this->product->effective_price,
            'line_total' => $this->lineTotal(),
            'is_available' => $reason === null,
            'unavailable_reason' => $reason,
            'product' => ProductResource::make($this->product),
        ];
    }
}
