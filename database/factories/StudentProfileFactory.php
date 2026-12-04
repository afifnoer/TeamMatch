<?php

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProfile>
 */
class StudentProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prodiOptions = config('teammatch.prodi_options', ['Teknik Informatika', 'Sistem Informasi']);

        return [
            'user_id' => User::factory()->student(),
            'nim' => fake()->unique()->numerify('2300018###'),
            'prodi' => fake()->randomElement($prodiOptions),
            'semester' => fake()->numberBetween(3, 7),
            'bio' => fake()->sentence(12),
            'photo' => null,
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'availability_description' => 'Tersedia untuk diskusi malam hari dan akhir pekan.',
            'experience' => 'Berpengalaman mengerjakan proyek web dan kompetisi mahasiswa.',
            'portfolio_url' => 'https://github.com/'.fake()->unique()->userName(),
            'profile_completion' => 85,
        ];
    }

    public function incomplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'semester' => null,
            'bio' => null,
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 20,
        ]);
    }

    public function notAvailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'availability_status' => AvailabilityStatus::NOT_AVAILABLE,
        ]);
    }
}
