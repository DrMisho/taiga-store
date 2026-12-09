<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Remembers which checkout a buyer's Idempotency-Key produced (BR-035).
 * Old keys are pruned daily by the scheduler (`model:prune`).
 */
class CheckoutIdempotencyKey extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where(
            'created_at',
            '<',
            now()->subDays(config('marketplace.idempotency_key_retention_days')),
        );
    }

    /**
     * @return BelongsTo<CheckoutGroup, $this>
     */
    public function checkoutGroup(): BelongsTo
    {
        return $this->belongsTo(CheckoutGroup::class);
    }
}
