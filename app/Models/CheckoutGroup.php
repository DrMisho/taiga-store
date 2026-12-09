<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\HasDisplayCode;
use App\Support\Money;
use Database\Factories\CheckoutGroupFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The buyer-facing grouping of one checkout (BR-005). It is not an order: it
 * has no status and no merchant. Created only by CheckoutService.
 */
class CheckoutGroup extends Model
{
    /** @use HasFactory<CheckoutGroupFactory> */
    use HasDisplayCode, HasFactory;

    public static function codePrefix(): string
    {
        return 'CG';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * Sum of the store orders that are not cancelled (BR-038). Derived on read;
     * `total_amount` stays the historical figure. Requires `storeOrders` loaded.
     *
     * @return Attribute<string, never>
     */
    protected function activeTotalAmount(): Attribute
    {
        return Attribute::get(fn (): string => Money::sum(
            $this->storeOrders
                ->reject(fn (StoreOrder $order): bool => $order->status === OrderStatus::Cancelled)
                ->pluck('total_amount'),
        ));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * @return HasMany<StoreOrder, $this>
     */
    public function storeOrders(): HasMany
    {
        return $this->hasMany(StoreOrder::class)->orderBy('id');
    }
}
