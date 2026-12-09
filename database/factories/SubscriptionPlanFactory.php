<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'الخطة الشهرية',
            'duration_months' => 1,
            'price' => '150000.00',
            'currency' => 'SYP',
            'is_active' => true,
        ];
    }

    /**
     * The seeded placeholder: no real price has been set yet.
     */
    public function unpriced(): static
    {
        return $this->state(['price' => '0.00']);
    }
}
