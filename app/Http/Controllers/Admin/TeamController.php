<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminEmergencyActionRequest;
use App\Models\Competition;
use App\Models\ConversationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TeamController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Pengawasan seluruh tim lintas kompetisi (GET /admin/teams).
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('q', '');
        $rawCompetitionId = $request->query('competition_id');
        $rawStatus = $request->query('status', '');
        $rawHasAdvisor = $request->query('has_advisor', '');

        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $competitionId = is_scalar($rawCompetitionId) && (string) $rawCompetitionId !== '' ? (int) $rawCompetitionId : null;
        $status = is_string($rawStatus) ? strtoupper(trim($rawStatus)) : '';
        $hasAdvisor = is_string($rawHasAdvisor) ? trim($rawHasAdvisor) : '';

        $query = Team::query()
            ->with([
                'competition:id,name,status',
                'leader:id,name,email',
                'advisor:id,name',
            ])
            ->withCount('activeMembers')
            ->orderByDesc('created_at');

        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(static function ($nested) use ($pattern): void {
                $nested->where('name', 'ilike', $pattern)
                    ->orWhereHas('leader', static fn ($q) => $q->where('name', 'ilike', $pattern))
                    ->orWhereHas('competition', static fn ($q) => $q->where('name', 'ilike', $pattern));
            });
        }

        if ($competitionId !== null && $competitionId > 0) {
            $query->where('competition_id', $competitionId);
        }

        if (in_array($status, array_column(TeamStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        if ($hasAdvisor === '1') {
            $query->whereNotNull('advisor_id');
        } elseif ($hasAdvisor === '0') {
            $query->whereNull('advisor_id');
        }

        $teams = $query->paginate(15)->withQueryString();
        $competitions = Competition::query()->orderBy('name')->get(['id', 'name', 'status']);

        return view('admin.teams.index', [
            'teams' => $teams,
            'competitions' => $competitions,
            'filters' => [
                'q' => $search,
                'competition_id' => $competitionId,
                'status' => $status,
                'has_advisor' => $hasAdvisor,
            ],
        ]);
    }

    /**
     * Detail pengawasan tim + panel intervensi darurat (GET /admin/teams/{team}).
     */
    public function show(Team $team): View
    {
        $team->load([
            'competition:id,name,organizer,status,registration_end,is_verified',
            'leader:id,name,email',
            'advisor:id,name,email',
            'advisor.lecturerProfile:id,user_id,prodi,expertise,advising_status',
            'activeMembers' => static fn ($q) => $q->with([
                'user:id,name,email',
                'user.studentProfile:id,user_id,nim,prodi,semester',
                'requirement:id,role_name',
            ])->orderBy('joined_at'),
            'requirements' => static fn ($q) => $q->with('skills:id,name')->withCount('activeMembers'),
            'interests:id,name',
            'availabilities',
        ]);

        return view('admin.teams.show', [
            'team' => $team,
        ]);
    }

    /**
     * Intervensi darurat: keluarkan anggota dari tim & chat + wajib reason (DELETE /admin/teams/{team}/members/{user}).
     */
    public function removeMember(AdminEmergencyActionRequest $request, Team $team, User $user): RedirectResponse
    {
        if ((int) $team->leader_id === (int) $user->id) {
            return back()->with(
                'warning',
                'Ketua Tim tidak dapat dikeluarkan secara langsung. Gunakan aksi Bubarkan Tim jika tim bermasalah.'
            );
        }

        $reason = (string) $request->validated('reason');

        /** @var array{error: ?string, level: string, leader_id: int} $removeResult */
        $removeResult = DB::transaction(function () use ($team, $user): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedTeam->leader_id === (int) $user->id) {
                return [
                    'error' => 'Ketua Tim tidak dapat dikeluarkan secara langsung. Gunakan aksi Bubarkan Tim jika tim bermasalah.',
                    'level' => 'warning',
                    'leader_id' => (int) $lockedTeam->leader_id,
                ];
            }

            /** @var TeamMember|null $membership */
            $membership = $lockedTeam->activeMembers()
                ->where('user_id', $user->id)
                ->first();

            if ($membership === null) {
                return [
                    'error' => 'Pengguna tersebut bukan anggota aktif di tim ini.',
                    'level' => 'error',
                    'leader_id' => (int) $lockedTeam->leader_id,
                ];
            }

            $membership->update([
                'status' => TeamMemberStatus::REMOVED,
                'left_at' => now(),
            ]);

            $this->removeFromTeamConversation($lockedTeam, $user->id);

            return [
                'error' => null,
                'level' => 'success',
                'leader_id' => (int) $lockedTeam->leader_id,
            ];
        });

        if ($removeResult['error'] !== null) {
            return back()->with($removeResult['level'], $removeResult['error']);
        }

        $this->auditLogService->record(
            action: 'admin.team.member_removed',
            model: $team,
            oldValues: [
                'team_id' => $team->id,
                'member_user_id' => $user->id,
                'member_status' => TeamMemberStatus::ACTIVE->value,
            ],
            newValues: [
                'member_user_id' => $user->id,
                'member_status' => TeamMemberStatus::REMOVED->value,
                'reason' => $reason,
            ],
            actor: $request->user(),
        );

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($team);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        $this->notificationService->send(
            user: $user->id,
            type: 'admin_member_removed',
            title: "Kamu Dikeluarkan dari {$team->name} oleh Admin",
            message: "Admin mengeluarkan kamu dari tim {$team->name} dan ruang chat tim. Alasan: {$reason}",
            data: [
                'url' => route('teams.my', [], false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        $this->notificationService->send(
            user: $removeResult['leader_id'],
            type: 'admin_member_removed',
            title: "Intervensi Admin pada {$team->name}",
            message: "Admin mengeluarkan {$user->name} dari tim {$team->name}. Alasan: {$reason}",
            data: [
                'url' => route('teams.show', $team, false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        return redirect()
            ->route('admin.teams.show', $team)
            ->with('success', "{$user->name} berhasil dikeluarkan dari tim melalui intervensi darurat Admin.");
    }

    /**
     * Intervensi darurat: lepas dosen pembimbing + wajib reason (DEC-10, DELETE /admin/teams/{team}/advisor).
     */
    public function detachAdvisor(AdminEmergencyActionRequest $request, Team $team): RedirectResponse
    {
        $reason = (string) $request->validated('reason');

        $formerAdvisorId = DB::transaction(function () use ($team): ?int {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->advisor_id === null) {
                return null;
            }

            $advisorId = (int) $lockedTeam->advisor_id;
            $lockedTeam->update(['advisor_id' => null]);
            $this->removeFromTeamConversation($lockedTeam, $advisorId);

            return $advisorId;
        });

        if ($formerAdvisorId === null) {
            return back()->with('warning', 'Tim ini belum memiliki Dosen Pembimbing aktif.');
        }

        $this->auditLogService->record(
            action: 'admin.team.advisor_detached',
            model: $team,
            oldValues: ['advisor_id' => $formerAdvisorId],
            newValues: ['advisor_id' => null, 'reason' => $reason],
            actor: $request->user(),
        );

        $this->notificationService->send(
            user: $formerAdvisorId,
            type: 'admin_advisor_detached',
            title: "Pembimbingan {$team->name} Dilepas oleh Admin",
            message: "Admin melepas status pembimbingan Anda pada tim {$team->name}. Alasan: {$reason}",
            data: [
                'url' => route('lecturer.teams.index', [], false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        $this->notificationService->send(
            user: $team->leader_id,
            type: 'admin_advisor_detached',
            title: "Dosen Pembimbing {$team->name} Dilepas oleh Admin",
            message: "Admin melepas Dosen Pembimbing dari tim {$team->name}. Alasan: {$reason}",
            data: [
                'url' => route('teams.show', ['team' => $team, 'tab' => 'advisor'], false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        return redirect()
            ->route('admin.teams.show', $team)
            ->with('success', 'Dosen Pembimbing berhasil dilepas dari tim dan ruang chat tim.');
    }

    /**
     * Intervensi darurat: bubarkan tim bermasalah/spam + wajib reason (DELETE /admin/teams/{team}).
     */
    public function destroy(AdminEmergencyActionRequest $request, Team $team): RedirectResponse
    {
        $reason = (string) $request->validated('reason');
        $teamId = $team->id;
        $teamName = $team->name;
        $competitionId = $team->competition_id;

        /** @var array{old_values: array<string, mixed>, notify_ids: list<int>} $summary */
        $summary = DB::transaction(function () use ($team, $reason): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'id' => $lockedTeam->id,
                'name' => $lockedTeam->name,
                'competition_id' => $lockedTeam->competition_id,
                'leader_id' => $lockedTeam->leader_id,
                'advisor_id' => $lockedTeam->advisor_id,
                'status' => $lockedTeam->status->value,
            ];

            $memberIds = $lockedTeam->activeMembers()->pluck('user_id')->all();
            $notifyIds = array_values(array_unique(array_filter(array_map('intval', [
                ...$memberIds,
                $lockedTeam->leader_id,
                $lockedTeam->advisor_id,
            ]))));

            $lockedTeam->joinRequests()
                ->where('status', RequestStatus::PENDING->value)
                ->update([
                    'status' => RequestStatus::CANCELLED->value,
                    'cancel_reason' => 'Tim dibubarkan oleh Admin: '.$reason,
                ]);

            $lockedTeam->invitations()
                ->where('status', RequestStatus::PENDING->value)
                ->update(['status' => RequestStatus::CANCELLED->value]);

            $lockedTeam->advisorRequests()
                ->where('status', RequestStatus::PENDING->value)
                ->update(['status' => RequestStatus::CANCELLED->value]);

            $lockedTeam->delete();

            return [
                'old_values' => $oldValues,
                'notify_ids' => $notifyIds,
            ];
        });

        $this->auditLogService->record(
            action: 'admin.team.disbanded',
            model: Team::class,
            oldValues: $summary['old_values'],
            newValues: ['deleted' => true, 'reason' => $reason],
            actor: $request->user(),
            modelId: $teamId,
        );

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForCompetition($competitionId);
        foreach ($summary['notify_ids'] as $affectedUserId) {
            RecommendationCacheInvalidator::invalidateForUser($affectedUserId);
        }

        if ($summary['notify_ids'] !== []) {
            $this->notificationService->sendMany(
                users: $summary['notify_ids'],
                type: 'admin_team_disbanded',
                title: "Tim {$teamName} Dibubarkan oleh Admin",
                message: "Admin membubarkan tim {$teamName}. Alasan: {$reason}",
                data: [
                    'url' => route('dashboard', [], false),
                    'entity_type' => 'team',
                    'entity_id' => $teamId,
                ],
            );
        }

        return redirect()
            ->route('admin.teams.index')
            ->with('success', "Tim \"{$teamName}\" berhasil dibubarkan melalui intervensi darurat Admin.");
    }

    private function removeFromTeamConversation(Team $team, int $userId): void
    {
        $conversationId = $team->conversation()->value('id');

        if ($conversationId !== null) {
            ConversationMember::query()
                ->where('conversation_id', $conversationId)
                ->where('user_id', $userId)
                ->delete();
        }
    }
}
