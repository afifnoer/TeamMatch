<?php

namespace App\Http\Controllers\Student;

use App\Contracts\RecommendationEngineInterface;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly RecommendationEngineInterface $recommendationEngine,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('studentProfile');

        $profileCompletion = (int) ($user->studentProfile?->profile_completion ?? 0);
        $minCompletion = (int) config('teammatch.profile_completion_min', 70);

        $activeTeamsBaseQuery = $user->teamMemberships()
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->whereHas('team', fn ($query) => $query->where('status', '!=', TeamStatus::COMPLETED->value));

        $activeTeamsCount = (clone $activeTeamsBaseQuery)->count();

        $leaderActiveTeamsCount = (clone $activeTeamsBaseQuery)
            ->whereHas('team', fn ($query) => $query->where('leader_id', $user->id))
            ->count();

        $activeTeams = (clone $activeTeamsBaseQuery)
            ->with([
                'team' => fn ($query) => $query
                    ->select(['id', 'competition_id', 'leader_id', 'name', 'status', 'max_members', 'updated_at'])
                    ->with([
                        'competition:id,name,registration_end',
                        'conversation:id,team_id',
                    ])
                    ->withCount('activeMembers'),
            ])
            ->orderByDesc('joined_at')
            ->limit(3)
            ->get()
            ->pluck('team')
            ->filter()
            ->values();

        $pendingInvitationsCount = $user->receivedInvitations()
            ->where('status', RequestStatus::PENDING->value)
            ->where(static fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();

        $pendingJoinRequestsCount = $user->joinRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->count();

        $upcomingCompetitions = Competition::query()
            ->select([
                'id',
                'name',
                'organizer',
                'competition_type',
                'registration_end',
                'is_verified',
                'status',
            ])
            ->where('status', CompetitionStatus::OPEN->value)
            ->withCount([
                'teams as open_teams_count' => fn ($query) => $query->where('status', TeamStatus::OPEN->value),
            ])
            ->orderBy('registration_end')
            ->limit(3)
            ->get();

        // TASK-040: Maks. 3 Rekomendasi Tim Teratas jika profil >= 70% dan ada kompetisi OPEN yang belum diikuti
        $topRecommendations = collect();
        $recommendedCompetition = null;

        if ($profileCompletion >= $minCompletion) {
            $joinedCompetitionIds = TeamMember::query()
                ->where('user_id', $user->id)
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->pluck('competition_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $candidateCompetitions = Competition::query()
                ->select(['id', 'name', 'organizer', 'status', 'registration_end'])
                ->where('status', CompetitionStatus::OPEN->value)
                ->whereNotIn('id', $joinedCompetitionIds)
                ->orderBy('registration_end')
                ->limit(5)
                ->get();

            foreach ($candidateCompetitions as $comp) {
                $recs = $this->recommendationEngine->recommendTeamsForStudent($user, $comp, 3);
                if ($recs->isNotEmpty()) {
                    $recommendedCompetition = $comp;
                    $topRecommendations = $recs;
                    break;
                }
            }
        }

        return view('student.dashboard', [
            'user' => $user,
            'profileCompletion' => $profileCompletion,
            'minCompletion' => $minCompletion,
            'activeTeamsCount' => $activeTeamsCount,
            'leaderActiveTeamsCount' => $leaderActiveTeamsCount,
            'activeTeams' => $activeTeams,
            'pendingInvitationsCount' => $pendingInvitationsCount,
            'pendingJoinRequestsCount' => $pendingJoinRequestsCount,
            'upcomingCompetitions' => $upcomingCompetitions,
            'topRecommendations' => $topRecommendations,
            'recommendedCompetition' => $recommendedCompetition,
        ]);
    }
}
