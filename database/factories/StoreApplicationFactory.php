<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Governorate;
use App\Models\StoreApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreApplication>
 */
class StoreApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_user_id' => User::factory()->merchant(),
            'name' => 'متجر '.fake()->unique()->company(),
            'description' => fake()->sentence(12),
            'phone' => '011'.fake()->numerify('#######'),
            'governorate_id' => Governorate::factory(),
            'city' => fake()->city(),
            'address_line' => fake()->streetAddress(),
            'status' => ApplicationStatus::PendingReview,
        ];
    }
}
