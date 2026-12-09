<?php

namespace Database\Factories;

use App\Models\CheckoutGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CheckoutGroup>
 */
class CheckoutGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'buyer_id' => User::factory(),
            'total_amount' => '10000.00',
            'currency' => 'SYP',
        ];
    }
}
