<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JoinRequest>
 */
class JoinRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory()->student(),
            'team_requirement_id' => null,
            'role_name' => 'Anggota Umum',
            'message' => 'Saya tertarik bergabung dan berkontribusi dalam tim ini.',
            'status' => RequestStatus::PENDING,
            'cancel_reason' => null,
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

    public function cancelled(?string $reason = 'Dibatalkan oleh pemohon'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::CANCELLED,
            'cancel_reason' => $reason,
        ]);
    }
}
