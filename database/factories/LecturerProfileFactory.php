<?php

namespace Database\Factories;

use App\Enums\AdvisingStatus;
use App\Models\LecturerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LecturerProfile>
 */
class LecturerProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prodiOptions = config('teammatch.prodi_options', ['Teknik Informatika', 'Sistem Informasi']);

        return [
            'user_id' => User::factory()->lecturer(),
            'prodi' => fake()->randomElement($prodiOptions),
            'expertise' => 'Software Engineering, Artificial Intelligence, Sistem Informasi',
            'advising_status' => AdvisingStatus::AVAILABLE,
            'bio' => fake()->sentence(14),
        ];
    }

    public function full(): static
    {
        return $this->state(fn (array $attributes) => [
            'advising_status' => AdvisingStatus::FULL,
        ]);
    }
}
