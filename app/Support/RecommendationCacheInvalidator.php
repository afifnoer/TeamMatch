<?php

namespace App\Support;

use App\Models\Team;
use Illuminate\Support\Facades\Cache;

class RecommendationCacheInvalidator
{
    public static function userVersion(int $userId): int
    {
        return (int) Cache::get(self::userKey($userId), 1);
    }

    public static function competitionVersion(int $competitionId): int
    {
        return (int) Cache::get(self::competitionKey($competitionId), 1);
    }

    public static function teamVersion(int $teamId): int
    {
        return (int) Cache::get(self::teamKey($teamId), 1);
    }

    public static function studentsPoolVersion(): int
    {
        return (int) Cache::get(self::studentsPoolKey(), 1);
    }

    public static function competitionsPoolVersion(): int
    {
        return (int) Cache::get(self::competitionsPoolKey(), 1);
    }

    public static function invalidateForUser(int $userId): void
    {
        self::bump(self::userKey($userId));
        self::bump(self::studentsPoolKey());
    }

    public static function invalidateForTeam(Team $team): void
    {
        self::bump(self::teamKey($team->id));
        self::bump(self::competitionKey($team->competition_id));
        self::bump(self::competitionsPoolKey());
    }

    public static function invalidateForCompetition(int $competitionId): void
    {
        self::bump(self::competitionKey($competitionId));
        self::bump(self::competitionsPoolKey());
    }

    private static function bump(string $key): void
    {
        Cache::add($key, 1);
        $incremented = Cache::increment($key);

        if ($incremented === false) {
            $next = ((int) Cache::get($key, 1)) + 1;
            Cache::forever($key, $next);
        }
    }

    private static function userKey(int $userId): string
    {
        return "rec:ver:user:{$userId}";
    }

    private static function competitionKey(int $competitionId): string
    {
        return "rec:ver:comp:{$competitionId}";
    }

    private static function teamKey(int $teamId): string
    {
        return "rec:ver:team:{$teamId}";
    }

    private static function studentsPoolKey(): string
    {
        return 'rec:ver:students_pool';
    }

    private static function competitionsPoolKey(): string
    {
        return 'rec:ver:competitions_pool';
    }
}
