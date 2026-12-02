<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\TeamRequirement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamRequirement>
 */
class TeamRequirementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'role_name' => fake()->randomElement(['Frontend Developer', 'Backend Developer', 'UI/UX Designer', 'ML Engineer', 'Researcher']),
            'description' => fake()->sentence(10),
            'quota' => 1,
        ];
    }
}
