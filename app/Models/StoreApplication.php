<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Support\MediaStorage;
use Database\Factories\StoreApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'description', 'phone', 'logo_path', 'governorate_id', 'city', 'address_line'])]
class StoreApplication extends Model
{
    /** @use HasFactory<StoreApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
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
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_user_id');
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * The initial cash request created when the application was approved.
     *
     * @return HasOne<SubscriptionRequest, $this>
     */
    public function subscriptionRequest(): HasOne
    {
        return $this->hasOne(SubscriptionRequest::class)->latestOfMany();
    }
}
