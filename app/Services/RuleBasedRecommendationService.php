<?php

namespace App\Services;

use App\Contracts\RecommendationEngineInterface;
use App\Enums\AvailabilityStatus;
use App\Enums\CompetitionStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Jobs\PersistRecommendationHistoryJob;
use App\Models\Competition;
use App\Models\Team;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class RuleBasedRecommendationService implements RecommendationEngineInterface
{
    /**
     * Mode A: Rekomendasi tim yang cocok untuk seorang mahasiswa pada kompetisi OPEN tertentu.
     */
    public function recommendTeamsForStudent(User $student, Competition $competition, int $limit = 20): Collection
    {
        if ($competition->status !== CompetitionStatus::OPEN) {
            return collect();
        }

        if (! $student->isStudent() || ! $student->is_active) {
            return collect();
        }

        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        $student->loadMissing([
            'studentProfile:id,user_id,prodi,semester,photo,bio,availability_status,experience,portfolio_url,profile_completion',
            'skills:id,name',
            'interests:id,name',
            'availabilities:id,user_id,day,start_time,end_time',
        ]);

        if ((int) ($student->studentProfile?->profile_completion ?? 0) < $minCompletion) {
            return collect();
        }

        // BR-01: Jika mahasiswa sudah aktif di tim mana pun pada kompetisi ini, tidak rekomendasikan tim baru
        $alreadyActiveInCompetition = $student->teamMemberships()
            ->where('competition_id', $competition->id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->exists();

        if ($alreadyActiveInCompetition) {
            return collect();
        }

        $limit = max(1, $limit);
        $userVer = RecommendationCacheInvalidator::userVersion($student->id);
        $compVer = RecommendationCacheInvalidator::competitionVersion($competition->id);
        $cacheKey = "rec:teams:u:{$student->id}:v:{$userVer}:c:{$competition->id}:v:{$compVer}:l:{$limit}";
        $ttlSeconds = (int) config('teammatch.recommendation.cache_ttl_seconds', 300);

        $preloadedTeamsById = null;

        /**
         * Simpan hanya array skalar murni di cache agar 100% kompatibel dengan Laravel 13
         * `serializable_classes => false` pada driver database/redis/file.
         *
         * @var list<array{
         *     team_id: int,
         *     score: float,
         *     breakdown: array{skill: float, interest: float, availability: float, experience: float, prodi: float},
         *     reasons: list<string>,
         *     updated_at_ts: int
         * }> $cachedRows
         */
        $wasCacheMiss = false;
        $cachedRows = Cache::remember($cacheKey, now()->addSeconds($ttlSeconds), function () use ($student, $competition, $limit, &$preloadedTeamsById, &$wasCacheMiss): array {
            $wasCacheMiss = true;
            // Candidate Filtering SQL (PRD §7.1, AC-10.2) + Eager Loading konstan (NFR-02 anti-N+1)
            $candidateTeams = Team::query()
                ->where('competition_id', $competition->id)
                ->where('status', TeamStatus::OPEN->value)
                ->whereRaw(
                    '(SELECT COUNT(*) FROM team_members WHERE team_members.team_id = teams.id AND team_members.status = ?) < teams.max_members',
                    [TeamMemberStatus::ACTIVE->value]
                )
                ->with([
                    'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
                    'activeMembers' => static fn ($q) => $q->select(['id', 'team_id', 'user_id', 'team_requirement_id', 'role_name', 'status']),
                    'activeMembers.user:id,name',
                    'activeMembers.user.studentProfile:id,user_id,prodi',
                    'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
                    'interests:id,name',
                    'availabilities:id,team_id,day,start_time,end_time',
                ])
                ->withCount('activeMembers')
                ->get();

            $preloadedTeamsById = $candidateTeams->keyBy('id');

            $scored = $candidateTeams->map(function (Team $team) use ($student): array {
                $evaluation = $this->scorePair($student, $team);

                return [
                    'team_id' => $team->id,
                    'score' => $evaluation['score'],
                    'breakdown' => $evaluation['breakdown'],
                    'reasons' => $evaluation['reasons'],
                    'updated_at_ts' => $team->updated_at?->getTimestamp() ?? 0,
                ];
            });

            return $this->sortAndLimit($scored, $limit)->all();
        });

        if ($cachedRows === []) {
            return collect();
        }

        if ($preloadedTeamsById === null) {
            $teamIds = array_column($cachedRows, 'team_id');
            $preloadedTeamsById = Team::query()
                ->whereIn('id', $teamIds)
                ->where('status', TeamStatus::OPEN->value)
                ->whereHas('competition', static fn ($q) => $q->where('status', CompetitionStatus::OPEN->value))
                ->with([
                    'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
                    'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
                    'interests:id,name',
                ])
                ->withCount('activeMembers')
                ->get()
                ->keyBy('id');
        }

        $results = collect($cachedRows)
            ->map(static function (array $row) use ($preloadedTeamsById): ?array {
                $team = $preloadedTeamsById->get($row['team_id']);
                if (! $team instanceof Team) {
                    return null;
                }

                return [
                    'team' => $team,
                    'team_id' => $row['team_id'],
                    'score' => $row['score'],
                    'breakdown' => $row['breakdown'],
                    'reasons' => $row['reasons'],
                ];
            })
            ->filter()
            ->values();

        if ($wasCacheMiss) {
            $this->dispatchHistoryRecords(
                requestUserId: $student->id,
                competitionId: $competition->id,
                records: $results->map(static fn (array $item): array => [
                    'team_id' => (int) $item['team_id'],
                    'candidate_user_id' => $student->id,
                    'score' => (float) $item['score'],
                    'breakdown' => $item['breakdown'],
                    'explanation' => $item['reasons'],
                ])->all(),
            );
        }

        return $results;
    }

    /**
     * Mode A (Lintas Lomba): Rekomendasi tim terbaik lintas seluruh kompetisi OPEN yang belum diikuti mahasiswa.
     */
    public function recommendTeamsAcrossOpenCompetitions(User $student, int $limit = 20): Collection
    {
        if (! $student->isStudent() || ! $student->is_active) {
            return collect();
        }

        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        $student->loadMissing([
            'studentProfile:id,user_id,prodi,semester,photo,bio,availability_status,experience,portfolio_url,profile_completion',
            'skills:id,name',
            'interests:id,name',
            'availabilities:id,user_id,day,start_time,end_time',
        ]);

        if ((int) ($student->studentProfile?->profile_completion ?? 0) < $minCompletion) {
            return collect();
        }

        $limit = max(1, $limit);
        $userVer = RecommendationCacheInvalidator::userVersion($student->id);
        $poolVer = RecommendationCacheInvalidator::competitionsPoolVersion();
        $cacheKey = "rec:teams:all:u:{$student->id}:v:{$userVer}:p:{$poolVer}:l:{$limit}";
        $ttlSeconds = (int) config('teammatch.recommendation.cache_ttl_seconds', 300);

        $preloadedTeamsById = null;

        /**
         * Simpan hanya array skalar murni di cache agar 100% kompatibel dengan Laravel 13
         * `serializable_classes => false` pada driver database/redis/file.
         *
         * @var list<array{
         *     team_id: int,
         *     competition_id: int,
         *     score: float,
         *     breakdown: array{skill: float, interest: float, availability: float, experience: float, prodi: float},
         *     reasons: list<string>,
         *     updated_at_ts: int
         * }> $cachedRows
         */
        $wasCacheMiss = false;
        $cachedRows = Cache::remember($cacheKey, now()->addSeconds($ttlSeconds), function () use ($student, $limit, &$preloadedTeamsById, &$wasCacheMiss): array {
            $wasCacheMiss = true;
            // BR-01: kecualikan seluruh kompetisi tempat mahasiswa sudah memiliki keanggotaan aktif
            $joinedCompetitionIds = $student->teamMemberships()
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->pluck('competition_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            // Candidate Filtering SQL lintas semua kompetisi OPEN + Eager Loading konstan (O(1) anti-N+1)
            $candidateTeams = Team::query()
                ->whereHas('competition', static fn ($q) => $q->where('status', CompetitionStatus::OPEN->value))
                ->when($joinedCompetitionIds !== [], static fn ($q) => $q->whereNotIn('competition_id', $joinedCompetitionIds))
                ->where('status', TeamStatus::OPEN->value)
                ->whereRaw(
                    '(SELECT COUNT(*) FROM team_members WHERE team_members.team_id = teams.id AND team_members.status = ?) < teams.max_members',
                    [TeamMemberStatus::ACTIVE->value]
                )
                ->with([
                    'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
                    'activeMembers' => static fn ($q) => $q->select(['id', 'team_id', 'user_id', 'team_requirement_id', 'role_name', 'status']),
                    'activeMembers.user:id,name',
                    'activeMembers.user.studentProfile:id,user_id,prodi',
                    'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
                    'interests:id,name',
                    'availabilities:id,team_id,day,start_time,end_time',
                ])
                ->withCount('activeMembers')
                ->get();

            $preloadedTeamsById = $candidateTeams->keyBy('id');

            $scored = $candidateTeams->map(function (Team $team) use ($student): array {
                $evaluation = $this->scorePair($student, $team);

                return [
                    'team_id' => $team->id,
                    'competition_id' => (int) $team->competition_id,
                    'score' => $evaluation['score'],
                    'breakdown' => $evaluation['breakdown'],
                    'reasons' => $evaluation['reasons'],
                    'updated_at_ts' => $team->updated_at?->getTimestamp() ?? 0,
                ];
            });

            return $this->sortAndLimit($scored, $limit)->all();
        });

        if ($cachedRows === []) {
            return collect();
        }

        if ($preloadedTeamsById === null) {
            $teamIds = array_column($cachedRows, 'team_id');
            $preloadedTeamsById = Team::query()
                ->whereIn('id', $teamIds)
                ->where('status', TeamStatus::OPEN->value)
                ->whereHas('competition', static fn ($q) => $q->where('status', CompetitionStatus::OPEN->value))
                ->with([
                    'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
                    'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
                    'interests:id,name',
                ])
                ->withCount('activeMembers')
                ->get()
                ->keyBy('id');
        }

        $results = collect($cachedRows)
            ->map(static function (array $row) use ($preloadedTeamsById): ?array {
                $team = $preloadedTeamsById->get($row['team_id']);
                if (! $team instanceof Team) {
                    return null;
                }

                return [
                    'team' => $team,
                    'team_id' => $row['team_id'],
                    'competition_id' => (int) $team->competition_id,
                    'score' => $row['score'],
                    'breakdown' => $row['breakdown'],
                    'reasons' => $row['reasons'],
                ];
            })
            ->filter()
            ->values();

        if ($wasCacheMiss) {
            $this->dispatchHistoryRecords(
                requestUserId: $student->id,
                competitionId: null,
                records: $results->map(static fn (array $item): array => [
                    'team_id' => (int) $item['team_id'],
                    'competition_id' => (int) $item['competition_id'],
                    'candidate_user_id' => $student->id,
                    'score' => (float) $item['score'],
                    'breakdown' => $item['breakdown'],
                    'explanation' => $item['reasons'],
                ])->all(),
            );
        }

        return $results;
    }

    /**
     * Mode B: Rekomendasi kandidat mahasiswa yang cocok untuk sebuah tim (opsional filter 1 posisi FE/BE).
     */
    public function recommendStudentsForTeam(Team $team, ?int $teamRequirementId = null, int $limit = 20): Collection
    {
        $team->loadMissing([
            'competition:id,name,status,registration_end',
            'activeMembers' => static fn ($q) => $q->select(['id', 'team_id', 'user_id', 'team_requirement_id', 'role_name', 'status']),
            'activeMembers.user:id,name',
            'activeMembers.user.studentProfile:id,user_id,prodi',
            'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
            'interests:id,name',
            'availabilities:id,team_id,day,start_time,end_time',
        ]);

        if ($team->competition === null || $team->competition->status !== CompetitionStatus::OPEN) {
            return collect();
        }

        if ($team->status !== TeamStatus::OPEN) {
            return collect();
        }

        $limit = max(1, $limit);
        $teamVer = RecommendationCacheInvalidator::teamVersion($team->id);
        $studentsVer = RecommendationCacheInvalidator::studentsPoolVersion();
        $reqKey = $teamRequirementId !== null ? (string) $teamRequirementId : 'all';
        $cacheKey = "rec:students:t:{$team->id}:v:{$teamVer}:s:{$studentsVer}:r:{$reqKey}:l:{$limit}";
        $ttlSeconds = (int) config('teammatch.recommendation.cache_ttl_seconds', 300);

        $preloadedStudentsById = null;

        /**
         * @var list<array{
         *     candidate_user_id: int,
         *     score: float,
         *     breakdown: array{skill: float, interest: float, availability: float, experience: float, prodi: float},
         *     reasons: list<string>,
         *     updated_at_ts: int
         * }> $cachedRows
         */
        $wasCacheMiss = false;
        $cachedRows = Cache::remember($cacheKey, now()->addSeconds($ttlSeconds), function () use ($team, $teamRequirementId, $limit, &$preloadedStudentsById, &$wasCacheMiss): array {
            $wasCacheMiss = true;
            $minCompletion = (int) config('teammatch.profile_completion_min', 70);

            // Candidate Filtering SQL (PRD §7.1, AC-10.1, DEC-17, SR-03 bebas PII)
            $candidates = User::query()
                ->select(['id', 'name', 'role', 'is_active', 'updated_at'])
                ->where('role', UserRole::STUDENT->value)
                ->where('is_active', true)
                ->whereKeyNot($team->leader_id)
                ->whereHas('studentProfile', static function ($query) use ($minCompletion): void {
                    $query->where('profile_completion', '>=', $minCompletion)
                        ->where('availability_status', '!=', AvailabilityStatus::NOT_AVAILABLE->value);
                })
                ->whereDoesntHave('teamMemberships', static function ($query) use ($team): void {
                    $query->where('competition_id', $team->competition_id)
                        ->where('status', TeamMemberStatus::ACTIVE->value);
                })
                ->with([
                    'studentProfile:id,user_id,prodi,semester,photo,bio,availability_status,experience,portfolio_url,profile_completion',
                    'skills:id,name',
                    'interests:id,name',
                    'availabilities:id,user_id,day,start_time,end_time',
                ])
                ->get();

            $preloadedStudentsById = $candidates->keyBy('id');

            $scored = $candidates->map(function (User $candidate) use ($team, $teamRequirementId): array {
                $evaluation = $this->scorePair($candidate, $team, $teamRequirementId);

                return [
                    'candidate_user_id' => $candidate->id,
                    'score' => $evaluation['score'],
                    'breakdown' => $evaluation['breakdown'],
                    'reasons' => $evaluation['reasons'],
                    'updated_at_ts' => $candidate->updated_at?->getTimestamp() ?? 0,
                ];
            });

            return $this->sortAndLimit($scored, $limit)->all();
        });

        if ($cachedRows === []) {
            return collect();
        }

        if ($preloadedStudentsById === null) {
            $studentIds = array_column($cachedRows, 'candidate_user_id');
            $preloadedStudentsById = User::query()
                ->select(['id', 'name', 'role', 'is_active', 'updated_at'])
                ->whereIn('id', $studentIds)
                ->where('is_active', true)
                ->with([
                    'studentProfile:id,user_id,prodi,semester,photo,bio,availability_status,experience,portfolio_url,profile_completion',
                    'skills:id,name',
                ])
                ->get()
                ->keyBy('id');
        }

        $results = collect($cachedRows)
            ->map(static function (array $row) use ($preloadedStudentsById): ?array {
                $candidate = $preloadedStudentsById->get($row['candidate_user_id']);
                if (! $candidate instanceof User) {
                    return null;
                }

                return [
                    'student' => $candidate,
                    'candidate_user_id' => $row['candidate_user_id'],
                    'score' => $row['score'],
                    'breakdown' => $row['breakdown'],
                    'reasons' => $row['reasons'],
                ];
            })
            ->filter()
            ->values();

        if ($wasCacheMiss) {
            $this->dispatchHistoryRecords(
                requestUserId: $team->leader_id,
                competitionId: $team->competition_id,
                records: $results->map(static fn (array $item): array => [
                    'team_id' => $team->id,
                    'candidate_user_id' => (int) $item['candidate_user_id'],
                    'score' => (float) $item['score'],
                    'breakdown' => $item['breakdown'],
                    'explanation' => $item['reasons'],
                ])->all(),
            );
        }

        return $results;
    }

    /**
     * Hitung skor kecocokan 5 parameter sesuai SRS §4.2 secara murni & deterministik.
     *
     * @return array{
     *     score: float,
     *     breakdown: array{skill: float, interest: float, availability: float, experience: float, prodi: float},
     *     reasons: list<string>
     * }
     */
    public function scorePair(User $student, Team $team, ?int $teamRequirementId = null): array
    {
        $neutral = (float) config('teammatch.recommendation.neutral_score', 50.0);
        $weights = config('teammatch.recommendation.weights', [
            'skill' => 0.40,
            'interest' => 0.25,
            'availability' => 0.20,
            'experience' => 0.10,
            'prodi' => 0.05,
        ]);

        // 1. S_skill (40%)
        [$skillScore, $skillReason] = $this->calculateSkillScore($student, $team, $teamRequirementId, $neutral);

        // 2. S_interest (25%)
        [$interestScore, $interestReason] = $this->calculateInterestScore($student, $team, $neutral);

        // 3. S_avail (20%)
        [$availScore, $availReason] = $this->calculateAvailabilityScore($student, $team, $neutral);

        // 4. S_exp (10%)
        [$expScore, $expReason] = $this->calculateExperienceScore($student);

        // 5. S_prodi (5%)
        [$prodiScore, $prodiReason] = $this->calculateProdiScore($student, $team);

        $totalScore = round(
            ((float) $weights['skill'] * $skillScore)
            + ((float) $weights['interest'] * $interestScore)
            + ((float) $weights['availability'] * $availScore)
            + ((float) $weights['experience'] * $expScore)
            + ((float) $weights['prodi'] * $prodiScore),
            2
        );

        $reasons = array_values(array_filter([
            $skillReason,
            $interestReason,
            $availReason,
            $expReason,
            $prodiReason,
        ], static fn (?string $reason): bool => $reason !== null && $reason !== ''));

        if ($reasons === []) {
            $reasons = ['Profil aktif memenuhi syarat dasar untuk kolaborasi pada kompetisi ini'];
        }

        return [
            'score' => $totalScore,
            'breakdown' => [
                'skill' => round($skillScore, 2),
                'interest' => round($interestScore, 2),
                'availability' => round($availScore, 2),
                'experience' => round($expScore, 2),
                'prodi' => round($prodiScore, 2),
            ],
            'reasons' => $reasons,
        ];
    }

    /**
     * @return array{0: float, 1: ?string}
     */
    private function calculateSkillScore(User $student, Team $team, ?int $teamRequirementId, float $neutral): array
    {
        $requirements = $team->requirements;

        if ($teamRequirementId !== null) {
            $targetRequirements = $requirements->where('id', $teamRequirementId);
        } else {
            $targetRequirements = $requirements->filter(static function (TeamRequirement $req): bool {
                $filled = $req->active_members_count ?? 0;

                return $filled < $req->quota;
            });
        }

        $requiredSkills = $targetRequirements
            ->flatMap(static fn (TeamRequirement $req) => $req->skills)
            ->unique('id')
            ->values();

        if ($requiredSkills->isEmpty()) {
            return [$neutral, 'Kebutuhan skill tim bersifat terbuka (skor netral)'];
        }

        $studentSkillIds = $student->skills->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $matchedSkills = $requiredSkills->filter(
            static fn ($skill): bool => in_array((int) $skill->id, $studentSkillIds, true)
        )->values();

        $totalRequired = $requiredSkills->count();
        $matchedCount = $matchedSkills->count();
        $score = ($matchedCount / $totalRequired) * 100.0;

        if ($matchedCount > 0) {
            $names = $matchedSkills->take(3)->pluck('name')->implode(', ');
            $suffix = $matchedCount > 3 ? ' +'.($matchedCount - 3) : '';

            return [$score, "Skill cocok: {$names}{$suffix} ({$matchedCount}/{$totalRequired})"];
        }

        return [$score, null];
    }

    /**
     * @return array{0: float, 1: ?string}
     */
    private function calculateInterestScore(User $student, Team $team, float $neutral): array
    {
        $teamInterests = $team->interests;

        if ($teamInterests->isEmpty()) {
            return [$neutral, null];
        }

        $studentInterestIds = $student->interests->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $matched = $teamInterests->filter(
            static fn ($interest): bool => in_array((int) $interest->id, $studentInterestIds, true)
        )->values();

        $totalTeamInterests = $teamInterests->count();
        $matchedCount = $matched->count();
        $score = ($matchedCount / $totalTeamInterests) * 100.0;

        if ($matchedCount > 0) {
            $names = $matched->take(3)->pluck('name')->implode(', ');

            return [$score, "Minat cocok: {$names}"];
        }

        return [$score, null];
    }

    /**
     * @return array{0: float, 1: ?string}
     */
    private function calculateAvailabilityScore(User $student, Team $team, float $neutral): array
    {
        $teamSlots = $team->availabilities;
        $slotCount = $teamSlots->count();

        if ($slotCount === 0) {
            return [$neutral, 'Jadwal diskusi tim fleksibel'];
        }

        $studentSlots = $student->availabilities;

        // DEC-17: Jika tim punya jadwal (D > 0) namun mahasiswa belum mengisi jadwal -> 0.0 deterministik
        if ($studentSlots->isEmpty()) {
            return [0.0, null];
        }

        $studentByDay = [];
        foreach ($studentSlots as $sSlot) {
            $dayValue = $sSlot->day instanceof \BackedEnum ? $sSlot->day->value : (string) $sSlot->day;
            $startMin = $this->timeToMinutes((string) $sSlot->start_time);
            $endMin = $this->timeToMinutes((string) $sSlot->end_time);

            if ($endMin > $startMin) {
                $studentByDay[$dayValue][] = [$startMin, $endMin];
            }
        }

        $ratioSum = 0.0;
        $validTeamSlots = 0;

        foreach ($teamSlots as $tSlot) {
            $dayValue = $tSlot->day instanceof \BackedEnum ? $tSlot->day->value : (string) $tSlot->day;
            $tStart = $this->timeToMinutes((string) $tSlot->start_time);
            $tEnd = $this->timeToMinutes((string) $tSlot->end_time);
            $duration = $tEnd - $tStart;

            if ($duration <= 0) {
                continue;
            }

            $validTeamSlots++;
            $overlapMinutes = 0;

            foreach ($studentByDay[$dayValue] ?? [] as [$sStart, $sEnd]) {
                $overlap = min($tEnd, $sEnd) - max($tStart, $sStart);
                if ($overlap > 0) {
                    $overlapMinutes += $overlap;
                }
            }

            $ratioSum += min(1.0, $overlapMinutes / $duration);
        }

        if ($validTeamSlots === 0) {
            return [$neutral, null];
        }

        $score = ($ratioSum / $validTeamSlots) * 100.0;
        $roundedPct = (int) round($score);

        if ($roundedPct > 0) {
            return [$score, "Jadwal cocok: overlap {$roundedPct}%"];
        }

        return [0.0, null];
    }

    /**
     * @return array{0: float, 1: ?string}
     */
    private function calculateExperienceScore(User $student): array
    {
        $profile = $student->studentProfile;
        $hasExperience = $profile !== null && trim((string) ($profile->experience ?? '')) !== '';
        $hasPortfolio = $profile !== null && trim((string) ($profile->portfolio_url ?? '')) !== '';

        $score = ($hasExperience ? 50.0 : 0.0) + ($hasPortfolio ? 50.0 : 0.0);

        if ($hasExperience && $hasPortfolio) {
            return [$score, 'Pengalaman & portofolio lengkap'];
        }

        if ($hasExperience || $hasPortfolio) {
            return [$score, $hasExperience ? 'Memiliki pengalaman lomba/proyek' : 'Memiliki tautan portofolio'];
        }

        return [0.0, null];
    }

    /**
     * @return array{0: float, 1: ?string}
     */
    private function calculateProdiScore(User $student, Team $team): array
    {
        $studentProdiRaw = trim((string) ($student->studentProfile?->prodi ?? ''));
        if ($studentProdiRaw === '') {
            return [0.0, null];
        }

        $leaderMember = $team->activeMembers->firstWhere('user_id', $team->leader_id);
        $leaderProdiRaw = trim((string) (
            $leaderMember?->user?->studentProfile?->prodi
            ?? ($team->relationLoaded('leader') ? $team->leader?->studentProfile?->prodi : '')
            ?? ''
        ));
        $leaderProdiKey = mb_strtolower($leaderProdiRaw);

        $counts = [];
        $displayNames = [];

        foreach ($team->activeMembers as $member) {
            $memberProdi = trim((string) ($member->user?->studentProfile?->prodi ?? ''));
            if ($memberProdi === '') {
                continue;
            }

            $key = mb_strtolower($memberProdi);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            $displayNames[$key] ??= $memberProdi;
        }

        $majorityKey = '';
        if ($counts === []) {
            $majorityKey = $leaderProdiKey;
            if ($leaderProdiKey !== '') {
                $displayNames[$leaderProdiKey] = $leaderProdiRaw;
            }
        } else {
            $maxFreq = max($counts);
            $topKeys = array_keys(array_filter($counts, static fn (int $c): bool => $c === $maxFreq));

            // Tie-breaker SRS §4.2: jika seri, gunakan prodi ketua tim
            if (count($topKeys) === 1) {
                $majorityKey = $topKeys[0];
            } elseif ($leaderProdiKey !== '' && in_array($leaderProdiKey, $topKeys, true)) {
                $majorityKey = $leaderProdiKey;
            } else {
                $majorityKey = $topKeys[0];
            }
        }

        if ($majorityKey !== '' && mb_strtolower($studentProdiRaw) === $majorityKey) {
            $label = $displayNames[$majorityKey] ?? $studentProdiRaw;

            return [100.0, "Satu program studi mayoritas tim ({$label})"];
        }

        return [0.0, null];
    }

    private function timeToMinutes(string $time): int
    {
        $parts = explode(':', trim($time));
        $hours = (int) ($parts[0] ?? 0);
        $minutes = (int) ($parts[1] ?? 0);

        return ($hours * 60) + $minutes;
    }

    /**
     * 4-level tie-breaker SRS §4.2:
     * (1) score DESC, (2) skill_score DESC, (3) availability_score DESC, (4) updated_at DESC.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    private function sortAndLimit(Collection $items, int $limit): Collection
    {
        return $items
            ->sort(static function (array $a, array $b): int {
                return [$b['score'], $b['breakdown']['skill'], $b['breakdown']['availability'], $b['updated_at_ts']]
                    <=> [$a['score'], $a['breakdown']['skill'], $a['breakdown']['availability'], $a['updated_at_ts']];
            })
            ->take($limit)
            ->values();
    }

    /**
     * @param  list<array{team_id: int, competition_id?: int, candidate_user_id: int, score: float, breakdown: array<string, float>, explanation: list<string>}>  $records
     */
    private function dispatchHistoryRecords(int $requestUserId, ?int $competitionId, array $records): void
    {
        if ($records === []) {
            return;
        }

        $algorithmVersion = (string) config('teammatch.recommendation.algorithm_version', 'rule_v1.0');
        $timestamp = now()->toDateTimeString();

        $payload = array_map(static fn (array $item): array => [
            'request_user_id' => $requestUserId,
            'team_id' => $item['team_id'],
            'candidate_user_id' => $item['candidate_user_id'],
            'competition_id' => (int) ($item['competition_id'] ?? $competitionId),
            'score' => $item['score'],
            'mode' => 'rule_based',
            'breakdown' => $item['breakdown'],
            'explanation' => $item['explanation'],
            'algorithm_version' => $algorithmVersion,
            'created_at' => $timestamp,
        ], array_slice($records, 0, 20));

        PersistRecommendationHistoryJob::dispatch($payload);
    }
}
