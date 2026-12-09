<?php

namespace App\Models;

use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionRequestType;
use Database\Factories\SubscriptionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Nothing is mass assignable: every column is a financial fact that only
 * SubscriptionService / MerchantOnboardingService may write.
 */
class SubscriptionRequest extends Model
{
    /** @use HasFactory<SubscriptionRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SubscriptionRequestType::class,
            'status' => SubscriptionRequestStatus::class,
            'quoted_amount' => 'decimal:2',
            'confirmed_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function awaitingCash(Builder $query): void
    {
        $query->where('status', SubscriptionRequestStatus::AwaitingCash);
    }

    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->where('status', SubscriptionRequestStatus::Confirmed);
    }

    public function isAwaitingCash(): bool
    {
        return $this->status === SubscriptionRequestStatus::AwaitingCash;
    }

    public function isConfirmed(): bool
    {
        return $this->status === SubscriptionRequestStatus::Confirmed;
    }

    /**
     * @return BelongsTo<StoreApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(StoreApplication::class, 'store_application_id');
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<SubscriptionPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }
}
