<?php

namespace App\Http\Controllers;

use App\Enums\CompetitionStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Http\Requests\Team\TransferLeaderRequest;
use App\Models\ConversationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamMemberController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Ketua mengeluarkan anggota aktif dari tim (BR-11, SR-05, BR-10).
     * Status anggota -> REMOVED, dikeluarkan dari chat tim, dan status FULL tetap FULL.
     */
    public function remove(Request $request, Team $team, User $user): RedirectResponse
    {
        Gate::authorize('manage', $team);

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat diubah keanggotaannya.');
        }

        if ($user->id === $request->user()->id) {
            return back()->with('warning', 'Ketua Tim tidak dapat mengeluarkan diri sendiri. Alihkan jabatan ketua atau bubarkan tim jika sendirian.');
        }

        $actorId = (int) $request->user()->id;

        $errorMessage = DB::transaction(function () use ($team, $user, $actorId): ?string {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                return 'Tim yang sudah ditandai selesai tidak dapat diubah keanggotaannya.';
            }

            if ((int) $lockedTeam->leader_id !== $actorId) {
                return 'Anda bukan lagi Ketua Tim ini.';
            }

            if ((int) $lockedTeam->leader_id === (int) $user->id) {
                return 'Ketua Tim tidak dapat mengeluarkan diri sendiri. Alihkan jabatan ketua atau bubarkan tim jika sendirian.';
            }

            /** @var TeamMember|null $membership */
            $membership = $lockedTeam->activeMembers()
                ->where('user_id', $user->id)
                ->first();

            if ($membership === null) {
                return 'Pengguna tersebut bukan anggota aktif di tim ini.';
            }

            $membership->update([
                'status' => TeamMemberStatus::REMOVED,
                'left_at' => now(),
            ]);

            $this->removeFromTeamConversation($lockedTeam, $user->id);

            // BR-10 & AC-05.3: Status FULL tidak otomatis berubah menjadi OPEN
            return null;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($team);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        $this->notificationService->send(
            user: $user->id,
            type: 'member_removed',
            title: "Kamu Dikeluarkan dari {$team->name}",
            message: "Ketua Tim {$team->name} telah mengeluarkan kamu dari keanggotaan dan ruang chat tim.",
            data: [
                'url' => route('teams.my', [], false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'overview'])
            ->with('success', "{$user->name} telah dikeluarkan dari tim dan ruang chat tim.");
    }

    /**
     * Anggota biasa keluar sendiri dari tim (Self-Leave — BR-14, BR-15, AC-05.2, AC-05.3).
     */
    public function leave(Request $request, Team $team): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $isActiveMember = $team->activeMembers()
            ->where('user_id', $user->id)
            ->exists();

        if (! $isActiveMember && $team->leader_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses atau mengubah data ini.');
        }

        // BR-15 & AC-05.2: Ketua tidak boleh keluar sebelum mengalihkan jabatan ketua
        if ($team->leader_id === $user->id) {
            return back()->with('warning', 'Alihkan jabatan Ketua Tim ke anggota lain terlebih dahulu sebelum keluar.');
        }

        $team->load('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat ditinggalkan.');
        }

        // BR-14: Self-leave hanya diizinkan saat kompetisi masih OPEN
        if ($team->competition->status !== CompetitionStatus::OPEN) {
            return back()->with('error', 'Pendaftaran kompetisi ini sudah ditutup; anggota tidak dapat keluar sendiri dari tim.');
        }

        /** @var array{error: ?string, level: string, leader_id: int} $leaveResult */
        $leaveResult = DB::transaction(function () use ($team, $user): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->with('competition')
                ->whereKey($team->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedTeam->leader_id === (int) $user->id) {
                return [
                    'error' => 'Alihkan jabatan Ketua Tim ke anggota lain terlebih dahulu sebelum keluar.',
                    'level' => 'warning',
                    'leader_id' => (int) $lockedTeam->leader_id,
                ];
            }

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                return [
                    'error' => 'Tim yang sudah ditandai selesai tidak dapat ditinggalkan.',
                    'level' => 'error',
                    'leader_id' => (int) $lockedTeam->leader_id,
                ];
            }

            if ($lockedTeam->competition->status !== CompetitionStatus::OPEN) {
                return [
                    'error' => 'Pendaftaran kompetisi ini sudah ditutup; anggota tidak dapat keluar sendiri dari tim.',
                    'level' => 'error',
                    'leader_id' => (int) $lockedTeam->leader_id,
                ];
            }

            /** @var TeamMember|null $membership */
            $membership = $lockedTeam->activeMembers()
                ->where('user_id', $user->id)
                ->first();

            if ($membership === null) {
                return [
                    'error' => 'Keanggotaan aktif kamu di tim ini tidak ditemukan.',
                    'level' => 'error',
                    'leader_id' => (int) $lockedTeam->leader_id,
                ];
            }

            $membership->update([
                'status' => TeamMemberStatus::LEFT,
                'left_at' => now(),
            ]);

            $this->removeFromTeamConversation($lockedTeam, $user->id);

            // BR-10 & AC-05.3: Tim FULL tetap FULL hingga Ketua membuka ulang secara manual
            return [
                'error' => null,
                'level' => 'success',
                'leader_id' => (int) $lockedTeam->leader_id,
            ];
        });

        if ($leaveResult['error'] !== null) {
            return back()->with($leaveResult['level'], $leaveResult['error']);
        }

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($team);
        RecommendationCacheInvalidator::invalidateForUser($user->id);

        $this->notificationService->send(
            user: $leaveResult['leader_id'],
            type: 'member_left',
            title: "Anggota Keluar dari {$team->name}",
            message: "{$user->name} telah keluar sendiri dari {$team->name}.",
            data: [
                'url' => route('teams.show', ['team' => $team, 'tab' => 'overview'], false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        return redirect()
            ->route('teams.my')
            ->with('success', "Kamu telah keluar dari tim {$team->name}.");
    }

    /**
     * Alihkan jabatan Ketua Tim ke anggota aktif lain (BR-15, DEC-14).
     * Mempertahankan team_requirement_id ketua baru agar kuota posisi tidak bocor,
     * serta mengubah mantan ketua ber-role_name 'Leader' (team_requirement_id NULL) menjadi 'Anggota Umum'.
     */
    public function transferLeader(TransferLeaderRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('manage', $team);

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Jabatan ketua pada tim yang sudah selesai tidak dapat dialihkan.');
        }

        $currentLeaderId = (int) $team->leader_id;
        $newLeaderId = (int) $request->validated('new_leader_id');

        if ($newLeaderId === $currentLeaderId) {
            return back()->with('warning', 'Pengguna tersebut sudah menjabat sebagai Ketua Tim saat ini.');
        }

        $result = DB::transaction(function () use ($team, $currentLeaderId, $newLeaderId): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                return ['error' => 'Jabatan ketua pada tim yang sudah selesai tidak dapat dialihkan.', 'name' => null];
            }

            if ((int) $lockedTeam->leader_id !== $currentLeaderId) {
                return ['error' => 'Jabatan Ketua Tim telah berubah. Muat ulang halaman untuk melihat status terbaru.', 'name' => null];
            }

            /** @var TeamMember|null $targetMembership */
            $targetMembership = $lockedTeam->activeMembers()
                ->with('user:id,name')
                ->where('user_id', $newLeaderId)
                ->first();

            if ($targetMembership === null) {
                return ['error' => 'Calon Ketua Tim harus merupakan anggota aktif di tim ini.', 'name' => null];
            }

            // DEC-14: Jabatan ketua ditentukan eksklusif oleh teams.leader_id.
            // team_requirement_id ketua baru tetap dipertahankan agar kuota tidak bocor.
            $lockedTeam->update(['leader_id' => $newLeaderId]);

            // DEC-14: Mantan ketua yang sebelumnya role_name = 'Leader' & team_requirement_id = NULL berubah ke 'Anggota Umum'
            /** @var TeamMember|null $formerLeaderMembership */
            $formerLeaderMembership = $lockedTeam->activeMembers()
                ->where('user_id', $currentLeaderId)
                ->first();

            if (
                $formerLeaderMembership !== null
                && $formerLeaderMembership->team_requirement_id === null
                && $formerLeaderMembership->role_name === 'Leader'
            ) {
                $formerLeaderMembership->update(['role_name' => 'Anggota Umum']);
            }

            return ['error' => null, 'name' => $targetMembership->user?->name];
        });

        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        $newLeaderName = $result['name'] ?? 'anggota terpilih';
        RecommendationCacheInvalidator::invalidateForTeam($team);

        $this->auditLogService->record(
            action: 'team.leader_transferred',
            model: $team,
            oldValues: ['leader_id' => $currentLeaderId],
            newValues: ['leader_id' => $newLeaderId],
            actor: $request->user(),
        );

        $this->notificationService->send(
            user: $newLeaderId,
            type: 'leader_transferred',
            title: "Kamu Kini Menjadi Ketua Tim {$team->name}",
            message: "Jabatan Ketua Tim {$team->name} telah dialihkan kepadamu. Kamu kini memiliki akses penuh untuk mengelola tim.",
            data: [
                'url' => route('teams.show', ['team' => $team, 'tab' => 'overview'], false),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'overview'])
            ->with('success', "Jabatan Ketua Tim berhasil dialihkan kepada {$newLeaderName}.");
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
