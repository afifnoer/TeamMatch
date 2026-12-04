<?php

namespace Database\Factories;

use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'competition_id' => Competition::factory()->open()->verified(),
            'leader_id' => User::factory()->student(),
            'advisor_id' => null,
            'name' => 'Tim '.fake()->unique()->words(2, true),
            'description' => fake()->paragraph(2),
            'min_members' => 2,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeamStatus::OPEN,
        ]);
    }

    public function full(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeamStatus::FULL,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeamStatus::CLOSED,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeamStatus::COMPLETED,
        ]);
    }
}
