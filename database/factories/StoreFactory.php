<?php

namespace Database\Factories;

use App\Enums\StoreStatus;
use App\Models\Governorate;
use App\Models\Store;
use App\Models\User;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An activated store with a valid subscription, i.e. one buyers can see.
 *
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'متجر '.fake()->unique()->company();

        return [
            'owner_user_id' => User::factory()->merchant(),
            'name' => $name,
            'slug' => Slug::unique($name, 'store'),
            'description' => fake()->sentence(12),
            'phone' => '011'.fake()->numerify('#######'),
            'governorate_id' => Governorate::factory(),
            'city' => fake()->city(),
            'address_line' => fake()->streetAddress(),
            'status' => StoreStatus::Active,
            'activated_at' => now(),
            'subscription_ends_at' => now()->addMonth(),
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => StoreStatus::Suspended]);
    }

    public function expired(): static
    {
        return $this->state(['subscription_ends_at' => now()->subDay()]);
    }

    public function expiringInDays(int $days): static
    {
        return $this->state(['subscription_ends_at' => now()->addDays($days)]);
    }
}
