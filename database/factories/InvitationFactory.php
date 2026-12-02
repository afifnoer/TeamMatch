<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'sender_id' => User::factory()->student(),
            'receiver_id' => User::factory()->student(),
            'team_requirement_id' => null,
            'role_name' => 'Anggota Umum',
            'message' => 'Kami mengundang Anda bergabung ke tim kami.',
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

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::REJECTED,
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
