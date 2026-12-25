<?php

namespace App\Http\Controllers\Student;

use App\Contracts\RecommendationEngineInterface;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\JoinRequest;
use App\Models\Skill;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExploreTeamController extends Controller
{
    public function __construct(
        private readonly RecommendationEngineInterface $recommendationEngine,
    ) {}

    /**
     * Menu Cari Tim Mahasiswa (TASK-039, SRS-FR-06, SRS-FR-10 Mode A, ROUTES_CONTRACT §2.6).
     * Tab 1: Rekomendasi Untukmu (Mode A per kompetisi OPEN).
     * Tab 2: Semua Tim (pencarian & filter lengkap + pagination 12 item).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('studentProfile');

        $hasExplicitAllFilters = $request->filled('q')
            || $request->filled('role_name')
            || $request->filled('skill_id')
            || $request->filled('interest_id')
            || $request->filled('prodi')
            || $request->filled('status')
            || $request->boolean('has_slot');

        $rawTab = $request->query('tab', '');
        $requestedTab = is_string($rawTab) ? $rawTab : '';
        $tab = $requestedTab !== ''
            ? ($requestedTab === 'all' ? 'all' : 'recommended')
            : ($hasExplicitAllFilters ? 'all' : 'recommended');

        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        $profileCompletion = (int) ($user->studentProfile?->profile_completion ?? 0);
        $profileCompleted = $profileCompletion >= $minCompletion;

        $openCompetitions = Competition::query()
            ->select(['id', 'name', 'organizer', 'competition_type', 'registration_end', 'is_verified', 'status'])
            ->where('status', CompetitionStatus::OPEN->value)
            ->orderBy('registration_end')
            ->get();

        $joinedCompetitionIds = TeamMember::query()
            ->where('user_id', $user->id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->pluck('competition_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        // Tab 1: Rekomendasi Untukmu (Mode A — default lintas semua kompetisi OPEN, atau filter per kompetisi)
        $rawCompId = $request->query('competition_id');
        $requestedCompetitionId = is_scalar($rawCompId) && (string) $rawCompId !== '' ? (int) $rawCompId : null;
        /** @var Competition|null $selectedCompetition */
        $selectedCompetition = $requestedCompetitionId !== null
            ? $openCompetitions->firstWhere('id', $requestedCompetitionId)
            : null;

        $eligibleOpenCompetitionsCount = $openCompetitions
            ->reject(static fn (Competition $comp): bool => in_array($comp->id, $joinedCompetitionIds, true))
            ->count();

        $alreadyJoinedSelectedCompetition = $selectedCompetition !== null
            ? in_array($selectedCompetition->id, $joinedCompetitionIds, true)
            : ($openCompetitions->isNotEmpty() && $eligibleOpenCompetitionsCount === 0);

        $recommendations = collect();
        if ($tab === 'recommended' && $profileCompleted && ! $alreadyJoinedSelectedCompetition) {
            $defaultLimit = (int) config('teammatch.recommendation.default_limit', 20);

            if ($selectedCompetition !== null) {
                $recommendations = $this->recommendationEngine->recommendTeamsForStudent(
                    student: $user,
                    competition: $selectedCompetition,
                    limit: $defaultLimit,
                );
            } elseif ($eligibleOpenCompetitionsCount > 0) {
                $recommendations = $this->recommendationEngine->recommendTeamsAcrossOpenCompetitions(
                    student: $user,
                    limit: $defaultLimit,
                );
            }
        }

        // Tab 2: Semua Tim (Filter lengkap SRS-FR-06, AC-06.1 default OPEN)
        $rawQ = $request->query('q', '');
        $rawRoleName = $request->query('role_name', '');
        $rawSkillId = $request->query('skill_id');
        $rawInterestId = $request->query('interest_id');
        $rawProdi = $request->query('prodi', '');
        $rawStatus = $request->query('status', 'open');

        $filters = [
            'q' => is_string($rawQ) ? trim($rawQ) : '',
            'competition_id' => $requestedCompetitionId,
            'role_name' => is_string($rawRoleName) ? trim($rawRoleName) : '',
            'skill_id' => is_scalar($rawSkillId) && (string) $rawSkillId !== '' ? (int) $rawSkillId : null,
            'interest_id' => is_scalar($rawInterestId) && (string) $rawInterestId !== '' ? (int) $rawInterestId : null,
            'prodi' => is_string($rawProdi) ? trim($rawProdi) : '',
            'status' => is_string($rawStatus) && strtolower(trim($rawStatus)) === 'all' ? 'all' : 'open',
            'has_slot' => $request->boolean('has_slot'),
        ];

        $teamsQuery = Team::query()
            ->whereHas('competition', static fn ($q) => $q->where('status', CompetitionStatus::OPEN->value))
            ->with([
                'competition:id,name,organizer,status,registration_end,is_verified',
                'requirements:id,team_id,role_name,quota',
                'requirements.skills:id,name',
                'interests:id,name',
            ])
            ->withCount('activeMembers');

        if ($filters['status'] === 'open') {
            $teamsQuery->where('status', TeamStatus::OPEN->value);
        } else {
            $teamsQuery->where('status', '!=', TeamStatus::COMPLETED->value);
        }

        if ($filters['q'] !== '') {
            $search = '%'.addcslashes($filters['q'], '\\%_').'%';
            $teamsQuery->where(static function ($q) use ($search): void {
                $q->where('name', 'ILIKE', $search)
                    ->orWhere('description', 'ILIKE', $search);
            });
        }

        if ($filters['competition_id'] !== null) {
            $teamsQuery->where('competition_id', $filters['competition_id']);
        }

        if ($filters['role_name'] !== '') {
            $roleSearch = '%'.addcslashes($filters['role_name'], '\\%_').'%';
            $teamsQuery->whereHas('requirements', static fn ($q) => $q->where('role_name', 'ILIKE', $roleSearch));
        }

        if ($filters['skill_id'] !== null) {
            $teamsQuery->whereHas('requirements.skills', static fn ($q) => $q->where('skills.id', $filters['skill_id']));
        }

        if ($filters['interest_id'] !== null) {
            $teamsQuery->whereHas('interests', static fn ($q) => $q->where('interests.id', $filters['interest_id']));
        }

        if ($filters['prodi'] !== '') {
            $prodiSearch = '%'.addcslashes($filters['prodi'], '\\%_').'%';
            $teamsQuery->whereHas('activeMembers.user.studentProfile', static fn ($q) => $q->where('prodi', 'ILIKE', $prodiSearch));
        }

        if ($filters['has_slot']) {
            $teamsQuery->whereRaw(
                '(SELECT COUNT(*) FROM team_members WHERE team_members.team_id = teams.id AND team_members.status = ?) < teams.max_members',
                [TeamMemberStatus::ACTIVE->value]
            );
        }

        $teams = $teamsQuery
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        $teams->getCollection()->each(static function (Team $team): void {
            $skills = $team->requirements
                ->flatMap(static fn (TeamRequirement $req) => $req->skills)
                ->unique('id')
                ->values();

            $team->setRelation('skills', $skills);
        });

        return view('student.explore-teams', [
            'tab' => $tab,
            'profileCompletion' => $profileCompletion,
            'minCompletion' => $minCompletion,
            'profileCompleted' => $profileCompleted,
            'openCompetitions' => $openCompetitions,
            'joinedCompetitionIds' => $joinedCompetitionIds,
            'selectedCompetition' => $selectedCompetition,
            'eligibleOpenCompetitionsCount' => $eligibleOpenCompetitionsCount,
            'alreadyJoinedSelectedCompetition' => $alreadyJoinedSelectedCompetition,
            'recommendations' => $recommendations,
            'teams' => $teams,
            'filters' => $filters,
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
            'interests' => Interest::query()->orderBy('name')->get(['id', 'name']),
            'prodiOptions' => config('teammatch.prodi_options', []),
        ]);
    }

    /**
     * Halaman Detail Tim Publik Non-Anggota tanpa PII (TASK-030, SRS-FR-06, SR-03, DEC-19).
     */
    public function show(Request $request, Team $team): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $isActiveMemberOfTeam = $team->leader_id === $user->id
            || $team->activeMembers()->where('user_id', $user->id)->exists();

        // DEC-19: Anggota aktif tim yang membuka /teams/{team}/public otomatis diarahkan ke /teams/{team}
        if ($user->isStudent() && $isActiveMemberOfTeam) {
            return redirect()->route('teams.show', $team);
        }

        // SR-03: Pilih hanya kolom publik — dilarang memuat nim, email, kontak, atau PII lainnya
        $team->load([
            'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
            'leader:id,name',
            'advisor:id,name',
            'advisor.lecturerProfile:id,user_id,prodi,expertise,advising_status',
            'activeMembers' => static fn ($q) => $q->with([
                'user:id,name',
                'user.studentProfile:id,user_id,prodi,semester,photo',
                'requirement:id,role_name',
            ])->orderBy('joined_at'),
            'requirements' => static fn ($q) => $q
                ->with('skills:id,name')
                ->withCount('activeMembers')
                ->orderBy('id'),
            'interests:id,name',
            'availabilities' => static fn ($q) => $q->orderBy('day')->orderBy('start_time'),
        ]);

        $activeMembersCount = $team->activeMembers->count();
        $remainingTotalSlots = max(0, $team->max_members - $activeMembersCount);
        $totalRequirementQuota = (int) $team->requirements->sum('quota');

        $requirementsWithSlots = $team->requirements->map(static function (TeamRequirement $requirement): array {
            $filled = (int) ($requirement->active_members_count ?? 0);
            $remaining = max(0, $requirement->quota - $filled);

            return [
                'model' => $requirement,
                'filled' => $filled,
                'remaining' => $remaining,
            ];
        })->values();

        $openRequirements = $requirementsWithSlots
            ->filter(static fn (array $item): bool => $item['remaining'] > 0)
            ->values();

        // DEC-13: Opsi "Anggota Umum" (team_requirement_id = NULL)
        $canApplyGeneral = $team->requirements->isEmpty()
            || ($openRequirements->isEmpty() && $remainingTotalSlots > 0 && $totalRequirementQuota < max(0, $team->max_members - 1));

        $alreadyActiveInSameCompetition = false;
        $hasPendingJoinRequest = false;
        $profileCompleted = false;

        if ($user->isStudent()) {
            $minCompletion = (int) config('teammatch.profile_completion_min', 70);
            $profileCompleted = (int) ($user->studentProfile?->profile_completion ?? 0) >= $minCompletion;

            $alreadyActiveInSameCompetition = TeamMember::query()
                ->where('user_id', $user->id)
                ->where('competition_id', $team->competition_id)
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->exists();

            $hasPendingJoinRequest = JoinRequest::query()
                ->where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->where('status', RequestStatus::PENDING->value)
                ->exists();
        }

        $isJoinable = $user->isStudent()
            && $team->competition->status === CompetitionStatus::OPEN
            && $team->status === TeamStatus::OPEN
            && $remainingTotalSlots > 0
            && ! $alreadyActiveInSameCompetition
            && ! $hasPendingJoinRequest
            && ($openRequirements->isNotEmpty() || $canApplyGeneral);

        return view('teams.public-show', [
            'team' => $team,
            'activeMembersCount' => $activeMembersCount,
            'remainingTotalSlots' => $remainingTotalSlots,
            'requirementsWithSlots' => $requirementsWithSlots,
            'openRequirements' => $openRequirements,
            'canApplyGeneral' => $canApplyGeneral,
            'alreadyActiveInSameCompetition' => $alreadyActiveInSameCompetition,
            'hasPendingJoinRequest' => $hasPendingJoinRequest,
            'profileCompleted' => $profileCompleted,
            'isJoinable' => $isJoinable,
        ]);
    }
}
