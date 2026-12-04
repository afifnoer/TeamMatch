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

        $pendingRequestsCount = $user->receivedAdvisorRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->count();

        $activeAdvisedTeamsCount = $user->advisedTeams()
            ->where('status', '!=', TeamStatus::COMPLETED->value)
            ->count();

        $openCompetitionsCount = Competition::query()
            ->where('status', CompetitionStatus::OPEN->value)
            ->count();

        return view('lecturer.dashboard', [
            'user' => $user,
            'advisingStatus' => $advisingStatus,
            'pendingRequestsCount' => $pendingRequestsCount,
            'activeAdvisedTeamsCount' => $activeAdvisedTeamsCount,
            'openCompetitionsCount' => $openCompetitionsCount,
        ]);
    }
}
