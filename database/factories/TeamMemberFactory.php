<?php

namespace Database\Factories;

use App\Enums\TeamMemberStatus;
use App\Models\Competition;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'competition_id' => fn (array $attributes) => Team::query()->whereKey($attributes['team_id'])->value('competition_id') ?? Competition::factory(),
            'user_id' => User::factory()->student(),
            'team_requirement_id' => null,
            'role_name' => 'Anggota Umum',
            'status' => TeamMemberStatus::ACTIVE,
            'joined_at' => now(),
            'left_at' => null,
        ];
    }

    public function leader(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);
    }

    public function left(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeamMemberStatus::LEFT,
            'left_at' => now(),
        ]);
    }

    public function removed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeamMemberStatus::REMOVED,
            'left_at' => now(),
        ]);
    }
}
