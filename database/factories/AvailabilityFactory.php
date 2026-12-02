<?php

namespace Database\Factories;

use App\Enums\DayOfWeek;
use App\Models\Availability;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Availability>
 */
class AvailabilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'day' => fake()->randomElement(DayOfWeek::cases()),
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
        ];
    }
}
