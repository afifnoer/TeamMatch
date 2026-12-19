<?php

namespace Database\Factories;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Competition>
 */
class CompetitionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Kompetisi '.fake()->unique()->words(3, true).' 2026';
        $types = config('teammatch.competition_types', ['Nasional', 'Internasional']);

        return [
            'created_by' => User::factory()->admin(),
            'name' => $name,
            'normalized_name' => Str::of($name)->lower()->replaceMatches('/[^a-z0-9\s]/', ' ')->squish()->toString(),
            'organizer' => fake()->company(),
            'description' => fake()->paragraph(2),
            'competition_type' => fake()->randomElement($types),
            'registration_end' => now()->addDays(fake()->numberBetween(5, 30)),
            'location' => 'Online / Nasional',
            'guide_url' => null,
            'normalized_guide_url' => null,
            'is_verified' => false,
            'status' => CompetitionStatus::OPEN,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompetitionStatus::OPEN,
            'registration_end' => now()->addDays(14),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompetitionStatus::CLOSED,
            'registration_end' => now()->subDays(5),
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
        ]);
    }
}
