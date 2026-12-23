<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class PersistRecommendationHistoryJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<array{
     *     request_user_id: int,
     *     team_id: int,
     *     candidate_user_id: int,
     *     competition_id: int,
     *     score: float,
     *     mode: string,
     *     breakdown: array<string, float>,
     *     explanation: list<string>,
     *     algorithm_version: string,
     *     created_at: string
     * }>  $records
     */
    public function __construct(
        public readonly array $records,
    ) {}

    public function handle(): void
    {
        if ($this->records === []) {
            return;
        }

        $rows = array_map(static fn (array $item): array => [
            'request_user_id' => $item['request_user_id'],
            'team_id' => $item['team_id'],
            'candidate_user_id' => $item['candidate_user_id'],
            'competition_id' => $item['competition_id'],
            'score' => $item['score'],
            'mode' => $item['mode'],
            'breakdown' => json_encode($item['breakdown'], JSON_THROW_ON_ERROR),
            'explanation' => json_encode($item['explanation'], JSON_THROW_ON_ERROR),
            'algorithm_version' => $item['algorithm_version'],
            'created_at' => $item['created_at'],
        ], $this->records);

        DB::table('recommendations')->insert($rows);
    }
}
