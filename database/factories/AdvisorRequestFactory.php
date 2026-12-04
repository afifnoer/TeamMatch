<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\AdvisorRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdvisorRequest>
 */
class AdvisorRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'sender_id' => User::factory()->student(),
            'lecturer_id' => User::factory()->lecturer(),
            'message' => 'Mohon kesediaan Bapak/Ibu untuk membimbing tim kami pada kompetisi ini.',
            'rejection_reason' => null,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(3),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::ACCEPTED,
        ]);
    }

    public function rejected(?string $reason = 'Jadwal pembimbingan sedang padat'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::REJECTED,
            'rejection_reason' => $reason,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::EXPIRED,
            'expires_at' => now()->subDay(),
        ]);
    }
}
