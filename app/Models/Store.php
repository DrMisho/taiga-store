<?php

namespace App\Models;

use App\Enums\StoreStatus;
use App\Exceptions\BusinessException;
use App\Models\Concerns\Searchable;
use App\Services\SubscriptionService;
use App\Support\MediaStorage;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Only the merchant-editable profile is fillable. Ownership, status and the
 * subscription horizon are assigned explicitly by services.
 */
#[Fillable(['name', 'description', 'phone', 'logo_path', 'governorate_id', 'city', 'address_line'])]
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory, Searchable;

    /** Eager-load column list for a store shown next to a product or an order. */
    public const SUMMARY_COLUMNS = 'id,name,slug,logo_path,phone,governorate_id,city,status,subscription_ends_at';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'activated_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    /**
     * Stores buyers may see and order from right now (BR-010): administratively
     * active AND inside a confirmed subscription period. Every public query goes
     * through this scope so the rule lives in exactly one place.
     */
    #[Scope]
    protected function visibleToBuyers(Builder $query): void
    {
        self::constrainVisibility($query->getQuery());
    }

    /**
     * The visibility rule itself, applicable to a `stores` query or to a join
     * on `stores` (Product::visibleToBuyers joins instead of using EXISTS).
     *
     * @template TQuery of QueryBuilder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function constrainVisibility(QueryBuilder $query): QueryBuilder
    {
        $query->where('stores.status', StoreStatus::Active);

        if (SubscriptionService::isEnabled()) {
            $query->where('stores.subscription_ends_at', '>', now());
        }

        return $query;
    }

    public function isSuspended(): bool
    {
        return $this->status === StoreStatus::Suspended;
    }

    /**
     * Evaluated against the clock on every call; never a stored flag (BR-073).
     * While subscriptions are suspended, every store is treated as valid (free).
     */
    public function hasValidSubscription(): bool
    {
        if (! SubscriptionService::isEnabled()) {
            return true;
        }

        return $this->subscription_ends_at?->isFuture() ?? false;
    }

    /**
     * May this store publish catalogue changes and receive new orders?
     */
    public function canSell(): bool
    {
        return ! $this->isSuspended() && $this->hasValidSubscription();
    }

    /**
     * Service-level guard for catalogue writes (BR-011). Policies give the
     * same answer for the UI; this is the check that cannot be bypassed.
     *
     * @throws BusinessException
     */
    public function ensureCanSell(): void
    {
        if ($this->isSuspended()) {
            throw BusinessException::forbidden('المتجر معلّق من قبل الإدارة. يرجى التواصل مع الدعم.', 'STORE_SUSPENDED');
        }

        if (! $this->hasValidSubscription()) {
            throw BusinessException::forbidden('اشتراك المتجر غير سارٍ. يرجى تجديد الاشتراك لمتابعة النشر.', 'STORE_SUBSCRIPTION_EXPIRED');
        }
    }

    public function subscriptionDaysLeft(): int
    {
        if (! SubscriptionService::isEnabled() || $this->subscription_ends_at === null) {
            return 0;
        }

        return $this->hasValidSubscription()
            ? (int) ceil(now()->diffInSeconds($this->subscription_ends_at) / 86400)
            : 0;
    }

    public function isExpiringSoon(): bool
    {
        if (! SubscriptionService::isEnabled()) {
            return false;
        }

        return $this->hasValidSubscription()
            && $this->subscriptionDaysLeft() <= config('marketplace.limits.expiring_soon_days');
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => MediaStorage::url($this->logo_path));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<PromotionBanner, $this>
     */
    public function banners(): HasMany
    {
        return $this->hasMany(PromotionBanner::class);
    }

    /**
     * @return HasMany<StoreOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<SubscriptionRequest, $this>
     */
    public function subscriptionRequests(): HasMany
    {
        return $this->hasMany(SubscriptionRequest::class);
    }
}
