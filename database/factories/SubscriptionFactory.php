<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\Subscription;
use App\Models\SubscriptionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'subscription_request_id' => fn (array $attributes) => SubscriptionRequest::factory()
                ->confirmed()
                ->state(['store_id' => $attributes['store_id']]),
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ];
    }
}
