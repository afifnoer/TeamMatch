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
        $teamAgg = Team::query()
            ->selectRaw('COUNT(*) as total_teams, COUNT(advisor_id) as advised_teams')
            ->first();
        $totalTeams = (int) ($teamAgg?->total_teams ?? 0);
        $advisedTeams = (int) ($teamAgg?->advised_teams ?? 0);

        $userAgg = User::query()
            ->selectRaw(
                'SUM(CASE WHEN role = ? AND is_active = true THEN 1 ELSE 0 END) as students_count, '
                .'SUM(CASE WHEN role = ? AND is_active = true THEN 1 ELSE 0 END) as lecturers_count, '
                .'SUM(CASE WHEN role = ? AND is_active = true THEN 1 ELSE 0 END) as admins_count, '
                .'SUM(CASE WHEN is_active = false THEN 1 ELSE 0 END) as inactive_users_count',
                [UserRole::STUDENT->value, UserRole::LECTURER->value, UserRole::ADMIN->value]
            )
            ->first();

        $compAgg = Competition::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as open_count, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed_count, '
                .'SUM(CASE WHEN is_verified = true THEN 1 ELSE 0 END) as verified_count',
                [CompetitionStatus::OPEN->value, CompetitionStatus::CLOSED->value]
            )
            ->first();

        $stats = [
            'students_count' => (int) ($userAgg?->students_count ?? 0),
            'lecturers_count' => (int) ($userAgg?->lecturers_count ?? 0),
            'admins_count' => (int) ($userAgg?->admins_count ?? 0),
            'inactive_users_count' => (int) ($userAgg?->inactive_users_count ?? 0),
            'open_competitions_count' => (int) ($compAgg?->open_count ?? 0),
            'closed_competitions_count' => (int) ($compAgg?->closed_count ?? 0),
            'verified_competitions_count' => (int) ($compAgg?->verified_count ?? 0),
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
