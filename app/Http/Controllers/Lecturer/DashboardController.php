<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\AdvisingStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('lecturerProfile');

        $advisingStatus = $user->lecturerProfile?->advising_status ?? AdvisingStatus::AVAILABLE;

        $pendingRequestsQuery = $user->receivedAdvisorRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->where('expires_at', '>', now());

        $pendingRequestsCount = (clone $pendingRequestsQuery)->count();

        $recentPendingRequests = (clone $pendingRequestsQuery)
            ->with([
                'team:id,competition_id,leader_id,name,status,max_members',
                'team.competition:id,name,status,registration_end',
                'sender:id,name',
            ])
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        $activeAdvisedTeamsQuery = $user->advisedTeams()
            ->where('status', '!=', TeamStatus::COMPLETED->value);

        $activeAdvisedTeamsCount = (clone $activeAdvisedTeamsQuery)->count();

        $activeAdvisedTeams = (clone $activeAdvisedTeamsQuery)
            ->with([
                'competition:id,name,status,registration_end',
                'leader:id,name',
                'conversation:id,team_id',
            ])
            ->withCount('activeMembers')
            ->orderByDesc('updated_at')
            ->limit(3)
            ->get();

        $completedAdvisedTeamsCount = $user->advisedTeams()
            ->where('status', TeamStatus::COMPLETED->value)
            ->count();

        $openCompetitionsCount = Competition::query()
            ->where('status', CompetitionStatus::OPEN->value)
            ->count();

        return view('lecturer.dashboard', [
            'user' => $user,
            'advisingStatus' => $advisingStatus,
            'pendingRequestsCount' => $pendingRequestsCount,
            'recentPendingRequests' => $recentPendingRequests,
            'activeAdvisedTeamsCount' => $activeAdvisedTeamsCount,
            'activeAdvisedTeams' => $activeAdvisedTeams,
            'completedAdvisedTeamsCount' => $completedAdvisedTeamsCount,
            'openCompetitionsCount' => $openCompetitionsCount,
        ]);
    }
}
