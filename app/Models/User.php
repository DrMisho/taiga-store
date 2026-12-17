<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Concerns\Searchable;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * `role` and `status` are intentionally not fillable: they are only ever set
 * explicitly by registration, the admin bootstrap and the moderation service.
 */
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, Searchable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * "Remember me" is not offered, so there is no remember_token column.
     * An empty name tells the session guard to skip it.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isMerchant(): bool
    {
        return $this->role === UserRole::Merchant;
    }

    public function isBuyer(): bool
    {
        return $this->role === UserRole::Buyer;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    /**
     * @return HasOne<Store, $this>
     */
    public function store(): HasOne
    {
        return $this->hasOne(Store::class, 'owner_user_id');
    }

    /**
     * @return HasMany<StoreApplication, $this>
     */
    public function storeApplications(): HasMany
    {
        return $this->hasMany(StoreApplication::class, 'merchant_user_id');
    }

    /**
     * @return HasOne<StoreApplication, $this>
     */
    public function latestStoreApplication(): HasOne
    {
        return $this->hasOne(StoreApplication::class, 'merchant_user_id')->latestOfMany();
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'buyer_id');
    }

    /**
     * @return HasMany<FavoriteProduct, $this>
     */
    public function favoriteProducts(): HasMany
    {
        return $this->hasMany(FavoriteProduct::class, 'buyer_id');
    }

    /**
     * @return HasMany<CheckoutGroup, $this>
     */
    public function checkoutGroups(): HasMany
    {
        return $this->hasMany(CheckoutGroup::class, 'buyer_id');
    }

    /**
     * @return HasMany<StoreOrder, $this>
     */
    public function storeOrders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'buyer_id');
    }

    /**
     * @return HasMany<SupportTicket, $this>
     */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
