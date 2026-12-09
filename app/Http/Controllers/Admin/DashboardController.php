<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $stats = [
            'students_count' => User::query()
                ->where('role', UserRole::STUDENT->value)
                ->where('is_active', true)
                ->count(),
            'lecturers_count' => User::query()
                ->where('role', UserRole::LECTURER->value)
                ->where('is_active', true)
                ->count(),
            'open_competitions_count' => Competition::query()
                ->where('status', CompetitionStatus::OPEN->value)
                ->count(),
            'teams_count' => Team::query()->count(),
        ];

        $recentCompetitions = Competition::query()
            ->select(['id', 'name', 'organizer', 'status', 'is_verified', 'registration_end'])
            ->withCount('teams')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'user' => $request->user(),
            'stats' => $stats,
            'recentCompetitions' => $recentCompetitions,
        ]);
    }
}
