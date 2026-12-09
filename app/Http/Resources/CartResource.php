<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The buyer's cart grouped by store, the way it will be split at checkout.
 * Totals count purchasable lines only and are an estimate until checkout.
 *
 * @property-read Collection<int, CartItem> $resource
 */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $total = fn (Collection $items): string => Money::sum(
            $items->filter(fn (CartItem $item): bool => $item->product->isPurchasable())
                ->map(fn (CartItem $item): string => $item->lineTotal()),
        );

        return [
            'stores' => $this->resource
                ->groupBy(fn (CartItem $item): int => $item->product->store_id)
                ->values()
                ->map(fn (Collection $items): array => [
                    'store' => StoreResource::make($items->first()->product->store),
                    'subtotal' => $total($items),
                    'items' => CartItemResource::collection($items),
                ]),
            'items_count' => $this->resource->count(),
            'total_amount' => $total($this->resource),
            'currency' => app(Settings::class)->currency(),
            'has_unavailable_items' => $this->resource->contains(
                fn (CartItem $item): bool => ! $item->product->isPurchasable(),
            ),
        ];
    }
}
