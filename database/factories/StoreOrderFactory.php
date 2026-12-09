<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\CheckoutGroup;
use App\Models\Store;
use App\Models\StoreOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare pending order for list and authorization tests. Tests about the
 * checkout itself create their orders through CheckoutService instead.
 *
 * @extends Factory<StoreOrder>
 */
class StoreOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'buyer_id' => User::factory(),
            'checkout_group_id' => fn (array $attributes) => CheckoutGroup::factory()->state([
                'buyer_id' => $attributes['buyer_id'],
                'total_amount' => $attributes['total_amount'],
            ]),
            'store_id' => Store::factory(),
            'buyer_name_snapshot' => fake()->name(),
            'buyer_phone_snapshot' => '09'.fake()->numerify('########'),
            'total_amount' => '10000.00',
            'currency' => 'SYP',
            'status' => OrderStatus::Pending,
        ];
    }

    public function status(OrderStatus $status): static
    {
        $column = $status->timestampColumn();

        return $this->state(['status' => $status] + ($column === null ? [] : [$column => now()]));
    }
}
