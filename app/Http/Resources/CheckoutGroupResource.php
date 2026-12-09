<?php

namespace App\Http\Resources;

use App\Models\CheckoutGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A purchase and the independent store orders it was split into. There is
 * deliberately no overall status: each store order has its own (BR-002).
 *
 * @mixin CheckoutGroup
 */
class CheckoutGroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'total_amount' => $this->total_amount,
            'active_total_amount' => $this->active_total_amount,
            'currency' => $this->currency,
            'created_at' => $this->created_at,
            'store_orders' => StoreOrderResource::collection($this->storeOrders),
        ];
    }
}
