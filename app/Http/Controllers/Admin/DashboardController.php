<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $totalTeams = Team::query()->count();
        $advisedTeams = Team::query()->whereNotNull('advisor_id')->count();

        $stats = [
            'students_count' => User::query()
                ->where('role', UserRole::STUDENT->value)
                ->where('is_active', true)
                ->count(),
            'lecturers_count' => User::query()
                ->where('role', UserRole::LECTURER->value)
                ->where('is_active', true)
                ->count(),
            'admins_count' => User::query()
                ->where('role', UserRole::ADMIN->value)
                ->where('is_active', true)
                ->count(),
            'inactive_users_count' => User::query()
                ->where('is_active', false)
                ->count(),
            'open_competitions_count' => Competition::query()
                ->where('status', CompetitionStatus::OPEN->value)
                ->count(),
            'closed_competitions_count' => Competition::query()
                ->where('status', CompetitionStatus::CLOSED->value)
                ->count(),
            'verified_competitions_count' => Competition::query()
                ->where('is_verified', true)
                ->count(),
            'teams_count' => $totalTeams,
            'advised_teams_count' => $advisedTeams,
            'advised_teams_percentage' => $totalTeams > 0
                ? round(($advisedTeams / $totalTeams) * 100, 1)
                : 0.0,
        ];

        $competitionReports = Competition::query()
            ->select(['id', 'name', 'organizer', 'competition_type', 'status', 'is_verified', 'registration_end'])
            ->withCount([
                'teams',
                'teams as open_teams_count' => static fn ($q) => $q->where('status', TeamStatus::OPEN->value),
                'teams as full_teams_count' => static fn ($q) => $q->where('status', TeamStatus::FULL->value),
                'teams as closed_teams_count' => static fn ($q) => $q->where('status', TeamStatus::CLOSED->value),
                'teams as completed_teams_count' => static fn ($q) => $q->where('status', TeamStatus::COMPLETED->value),
                'teams as advised_teams_count' => static fn ($q) => $q->whereNotNull('advisor_id'),
            ])
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderByDesc('teams_count')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $recentLogs = ActivityLog::query()
            ->with('user:id,name,role')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'user' => $request->user(),
            'stats' => $stats,
            'competitionReports' => $competitionReports,
            'recentLogs' => $recentLogs,
        ]);
    }
}
