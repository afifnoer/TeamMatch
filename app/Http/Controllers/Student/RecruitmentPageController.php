<?php

namespace App\Http\Controllers\Student;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RecruitmentPageController extends Controller
{
    /**
     * Menu Rekrutmen Mahasiswa: Tab Undangan Masuk & Tab Lamaran Saya (TASK-035, ROUTES_CONTRACT §2.8).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->query('tab') === 'applications' ? 'applications' : 'invitations';

        $invitations = Invitation::query()
            ->where('receiver_id', $user->id)
            ->with([
                'team:id,competition_id,leader_id,name,status,max_members',
                'team.competition:id,name,organizer,status,registration_end',
                'sender:id,name',
                'requirement:id,role_name,quota',
            ])
            ->orderByRaw("CASE WHEN status = 'PENDING' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        $joinRequests = JoinRequest::query()
            ->where('user_id', $user->id)
            ->with([
                'team:id,competition_id,leader_id,name,status,max_members',
                'team.competition:id,name,organizer,status,registration_end',
                'team.leader:id,name',
                'requirement:id,role_name,quota',
            ])
            ->orderByRaw("CASE WHEN status = 'PENDING' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        $pendingInvitationsCount = $invitations
            ->filter(static fn (Invitation $inv): bool => $inv->status === RequestStatus::PENDING && ($inv->expires_at === null || $inv->expires_at->isFuture()))
            ->count();

        $pendingApplicationsCount = $joinRequests
            ->filter(static fn (JoinRequest $req): bool => $req->status === RequestStatus::PENDING)
            ->count();

        return view('student.recruitment', [
            'tab' => $tab,
            'invitations' => $invitations,
            'joinRequests' => $joinRequests,
            'pendingInvitationsCount' => $pendingInvitationsCount,
            'pendingApplicationsCount' => $pendingApplicationsCount,
        ]);
    }
}
