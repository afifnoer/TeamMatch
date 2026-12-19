<?php

namespace App\Http\Controllers\Student;

use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExploreTeamController extends Controller
{
    /**
     * Halaman Detail Tim Publik Non-Anggota tanpa PII (TASK-030, SRS-FR-06, SR-03, DEC-19).
     * Jika pengakses adalah mahasiswa yang merupakan anggota aktif / ketua tim ini,
     * otomatis diarahkan ke halaman internal teams.show (DEC-19).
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

        // DEC-13: Opsi "Anggota Umum" (team_requirement_id = NULL) diizinkan jika tim belum punya posisi spesifik
        // ATAU semua posisi spesifik penuh sementara masih ada sisa slot umum (active < max & SUM(quota) < max - 1)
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
