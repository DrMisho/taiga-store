<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => TicketType::Inquiry,
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'status' => TicketStatus::Open,
        ];
    }

    public function closed(): static
    {
        return $this->state(['status' => TicketStatus::Closed]);
    }
}
