<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\HasDisplayCode;
use App\Models\Concerns\Searchable;
use Database\Factories\StoreOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One store's independent order inside a checkout group (BR-002).
 *
 * Nothing is mass assignable. Rows are created by CheckoutService and `status`
 * changes exclusively through OrderTransitionService.
 */
class StoreOrder extends Model
{
    /** @use HasFactory<StoreOrderFactory> */
    use HasDisplayCode, HasFactory, Searchable;

    public static function codePrefix(): string
    {
        return 'SO';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'processing_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CheckoutGroup, $this>
     */
    public function checkoutGroup(): BelongsTo
    {
        return $this->belongsTo(CheckoutGroup::class);
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function buyerGovernorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class, 'buyer_governorate_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }
}
