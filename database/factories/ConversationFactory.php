<?php

namespace Database\Factories;

use App\Models\Competition;
use App\Models\Conversation;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'competition_id' => fn (array $attributes) => Team::query()->whereKey($attributes['team_id'])->value('competition_id') ?? Competition::factory(),
        ];
    }
}
