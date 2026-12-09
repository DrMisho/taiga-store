<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\StoreOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One store's order as its buyer sees it. Everything shown comes from the
 * snapshots taken at checkout, not from the live product.
 *
 * @mixin StoreOrder
 */
class StoreOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'checkout_group_id' => $this->checkout_group_id,
            'store' => StoreResource::make($this->whenLoaded('store')),
            'status' => $this->status,
            'status_label' => $this->status->label(),
            // BR-042: a buyer may cancel only while the store has not confirmed yet.
            'can_cancel' => $this->status === OrderStatus::Pending,
            'total_amount' => $this->total_amount,
            'currency' => $this->currency,
            'buyer_note' => $this->buyer_note,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (OrderItem $item): array => [
                'product_id' => $item->product_id,
                'name' => $item->product_title_snapshot,
                'type' => $item->product_type_snapshot,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])),
            'history' => $this->whenLoaded('histories', fn () => $this->histories->map(fn (OrderStatusHistory $entry): array => [
                'from_status' => $entry->from_status,
                'to_status' => $entry->to_status,
                'note' => $entry->note,
                'created_at' => $entry->created_at,
            ])),
            'created_at' => $this->created_at,
            'confirmed_at' => $this->confirmed_at,
            'processing_at' => $this->processing_at,
            'completed_at' => $this->completed_at,
            'cancelled_at' => $this->cancelled_at,
        ];
    }
}
