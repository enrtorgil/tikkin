<?php

namespace Database\Factories;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    public function definition(): array
    {
        $clockIn = fake()->dateTimeBetween('-1 month', '-1 day');

        return [
            'user_id' => User::factory(),
            'clock_in' => $clockIn,
            'clock_out' => (clone $clockIn)->modify('+8 hours'),
            'closed_automatically' => false,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'clock_in' => now()->subHours(2),
            'clock_out' => null,
        ]);
    }

    public function closedAutomatically(): static
    {
        return $this->state(fn (array $attributes) => [
            'closed_automatically' => true,
        ]);
    }
}
