<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\RequestStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdvisorController extends Controller
{
    /**
     * Menu Pengajuan Bimbingan Masuk (GET /lecturer/advisor-requests).
     */
    public function requests(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->query('tab', 'pending') === 'history' ? 'history' : 'pending';

        $allRequests = $user->receivedAdvisorRequests()
            ->with([
                'team' => static function ($query): void {
                    $query->with([
                        'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
                        'leader:id,name',
                        'activeMembers' => static fn ($q) => $q->with([
                            'user:id,name',
                            'user.studentProfile:id,user_id,prodi,semester',
                            'requirement:id,role_name',
                        ])->orderBy('joined_at'),
                    ])->withCount('activeMembers');
                },
                'sender:id,name',
            ])
            ->orderByDesc('created_at')
            ->get();

        $pendingRequests = $allRequests
            ->filter(static fn ($req): bool => $req->status === RequestStatus::PENDING && ($req->expires_at === null || $req->expires_at->isFuture()))
            ->values();

        $historyRequests = $allRequests
            ->filter(static fn ($req): bool => ! ($req->status === RequestStatus::PENDING && ($req->expires_at === null || $req->expires_at->isFuture())))
            ->values();

        return view('lecturer.advisor-requests', [
            'tab' => $tab,
            'pendingRequests' => $pendingRequests,
            'historyRequests' => $historyRequests,
        ]);
    }

    /**
     * Menu Tim Bimbingan: Tab Sedang Dibimbing & Tab Riwayat Selesai (GET /lecturer/teams).
     */
    public function teams(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->query('tab', 'active') === 'completed' ? 'completed' : 'active';

        $advisedTeams = $user->advisedTeams()
            ->with([
                'competition:id,name,organizer,competition_type,status,registration_end,is_verified',
                'leader:id,name',
                'conversation:id,team_id',
                'requirements:id,team_id,role_name,quota',
            ])
            ->withCount('activeMembers')
            ->orderByDesc('updated_at')
            ->get();

        $activeTeams = $advisedTeams
            ->filter(static fn (Team $team): bool => $team->status !== TeamStatus::COMPLETED)
            ->values();

        $completedTeams = $advisedTeams
            ->filter(static fn (Team $team): bool => $team->status === TeamStatus::COMPLETED)
            ->values();

        return view('lecturer.advised-teams', [
            'tab' => $tab,
            'activeTeams' => $activeTeams,
            'completedTeams' => $completedTeams,
        ]);
    }

    /**
     * Detail Tim Bimbingan Read-Only (BR-20 — GET /lecturer/teams/{team}).
     */
    public function showTeam(Request $request, Team $team): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($team->advisor_id === null || (int) $team->advisor_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses atau mengubah data ini.');
        }

        $team->load([
            'competition:id,name,organizer,competition_type,status,registration_end,is_verified,guide_url',
            'leader:id,name',
            'activeMembers' => static fn ($q) => $q->with([
                'user:id,name',
                'user.studentProfile:id,user_id,prodi,semester,photo',
                'requirement:id,role_name',
            ])->orderBy('joined_at'),
            'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
            'interests:id,name',
            'availabilities',
            'conversation:id,team_id',
        ]);

        return view('lecturer.team-show', [
            'team' => $team,
        ]);
    }
}
