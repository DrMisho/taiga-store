<?php

namespace Database\Factories;

use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionRequestType;
use App\Models\Store;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A renewal request awaiting cash by default.
 *
 * @extends Factory<SubscriptionRequest>
 */
class SubscriptionRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'plan_id' => SubscriptionPlan::factory(),
            'type' => SubscriptionRequestType::Renewal,
            'quoted_amount' => '150000.00',
            'currency' => 'SYP',
            'status' => SubscriptionRequestStatus::AwaitingCash,
        ];
    }

    public function confirmed(string $amount = '150000.00'): static
    {
        return $this->state([
            'status' => SubscriptionRequestStatus::Confirmed,
            'confirmed_amount' => $amount,
            'confirmed_by' => User::factory()->admin(),
            'confirmed_at' => now(),
        ]);
    }
}
