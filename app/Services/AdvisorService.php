<?php

namespace App\Services;

use App\Enums\AdvisingStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Exceptions\AdvisorException;
use App\Models\AdvisorRequest;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class AdvisorService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Direktori Dosen Pembimbing aktif dengan filter pencarian (nama/keahlian/prodi) & prodi,
     * lengkap dengan beban bimbingan aktif (status tim != COMPLETED).
     *
     * @return Collection<int, User>
     */
    public function listAvailableLecturers(?string $search = null, ?string $prodi = null): Collection
    {
        $cleanSearch = $search !== null ? trim($search) : '';
        $cleanProdi = $prodi !== null ? trim($prodi) : '';

        $lecturers = User::query()
            ->select(['id', 'name', 'role', 'is_active'])
            ->where('role', UserRole::LECTURER->value)
            ->where('is_active', true)
            ->with('lecturerProfile:id,user_id,prodi,expertise,advising_status,bio')
            ->withCount([
                'advisedTeams as active_teams_count' => static fn ($q) => $q->where('status', '!=', TeamStatus::COMPLETED->value),
            ])
            ->when($cleanProdi !== '', static function ($query) use ($cleanProdi): void {
                $query->whereHas('lecturerProfile', static function ($profileQuery) use ($cleanProdi): void {
                    $profileQuery->where('prodi', $cleanProdi);
                });
            })
            ->when($cleanSearch !== '', static function ($query) use ($cleanSearch): void {
                $pattern = '%'.addcslashes($cleanSearch, '\\%_').'%';

                $query->where(static function ($nested) use ($pattern): void {
                    $nested->where('name', 'ilike', $pattern)
                        ->orWhereHas('lecturerProfile', static function ($profileQuery) use ($pattern): void {
                            $profileQuery->where('expertise', 'ilike', $pattern)
                                ->orWhere('prodi', 'ilike', $pattern)
                                ->orWhere('bio', 'ilike', $pattern);
                        });
                });
            })
            ->orderBy('name')
            ->get();

        // Urutkan dosen AVAILABLE di atas FULL, lalu beban bimbingan terkecil, lalu nama
        return $lecturers
            ->sortBy(static function (User $lecturer): array {
                $isAvailable = $lecturer->lecturerProfile?->advising_status === AdvisingStatus::AVAILABLE;

                return [
                    $isAvailable ? 0 : 1,
                    (int) ($lecturer->active_teams_count ?? 0),
                    mb_strtolower($lecturer->name),
                ];
            })
            ->values();
    }

    /**
     * Ketua Tim mengajukan permohonan Dosen Pembimbing (BR-17, BR-18, BR-26).
     */
    public function createRequest(
        User $leader,
        Team $team,
        User $lecturer,
        string $message,
        ?int $expiresInDays = null,
    ): AdvisorRequest {
        if (! $leader->isStudent() || (int) $team->leader_id !== (int) $leader->id) {
            throw new AdvisorException('Anda tidak memiliki izin untuk mengajukan Dosen Pembimbing untuk tim ini.');
        }

        $team->loadMissing('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            throw new AdvisorException('Tim yang sudah ditandai selesai tidak dapat mengajukan Dosen Pembimbing.');
        }

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            throw new AdvisorException(
                'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.'
            );
        }

        // BR-17 / AC-09.1: Anggota aktif wajib memenuhi min_members tim
        $activeCount = $team->activeMembers()->count();
        if ($activeCount < $team->min_members) {
            throw new AdvisorException(
                'Jumlah anggota aktif belum mencapai batas minimal tim untuk mengajukan Dosen Pembimbing.',
                'warning'
            );
        }

        // BR-18: Maksimal 1 dosen pembimbing aktif
        if ($team->advisor_id !== null) {
            throw new AdvisorException(
                'Tim ini sudah memiliki Dosen Pembimbing aktif.',
                'warning'
            );
        }

        // Lazily tandai pengajuan PENDING yang sudah melewati expires_at sebagai EXPIRED
        $team->advisorRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->where('expires_at', '<=', now())
            ->update(['status' => RequestStatus::EXPIRED->value]);

        // BR-18 / AC-09.2: Maksimal 1 pengajuan PENDING per tim
        $hasPending = $team->advisorRequests()
            ->where('status', RequestStatus::PENDING->value)
            ->exists();

        if ($hasPending) {
            throw new AdvisorException(
                'Batalkan pengajuan dosen yang sedang menunggu sebelum mengajukan ke dosen lain.',
                'warning'
            );
        }

        if (! $lecturer->isLecturer() || ! $lecturer->is_active) {
            throw new AdvisorException('Dosen pembimbing tujuan tidak valid atau sedang tidak aktif.');
        }

        $lecturer->loadMissing('lecturerProfile');

        if ($lecturer->lecturerProfile === null || $lecturer->lecturerProfile->advising_status !== AdvisingStatus::AVAILABLE) {
            throw new AdvisorException(
                'Dosen yang dipilih sedang berstatus Penuh dan belum menerima bimbingan baru.',
                'warning'
            );
        }

        $defaultDays = (int) config('teammatch.default_invitation_expiry_days', 3);
        $maxDays = (int) config('teammatch.max_invitation_expiry_days', 14);
        $days = max(1, min($maxDays, $expiresInDays ?? $defaultDays));

        $candidateExpiry = now()->addDays($days);
        $competitionEnd = $team->competition->registration_end;
        $expiresAt = ($competitionEnd !== null && $candidateExpiry->greaterThan($competitionEnd))
            ? $competitionEnd
            : $candidateExpiry;

        $cleanMessage = trim($message);

        try {
            $advisorRequest = AdvisorRequest::query()->create([
                'team_id' => $team->id,
                'sender_id' => $leader->id,
                'lecturer_id' => $lecturer->id,
                'message' => $cleanMessage,
                'rejection_reason' => null,
                'status' => RequestStatus::PENDING,
                'expires_at' => $expiresAt,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new AdvisorException(
                'Batalkan pengajuan dosen yang sedang menunggu sebelum mengajukan ke dosen lain.',
                'warning'
            );
        }

        $this->notificationService->send(
            user: $lecturer->id,
            type: 'advisor_request_received',
            title: "Pengajuan Bimbingan Baru dari {$team->name}",
            message: "{$leader->name} (Ketua {$team->name}) mengajukan permohonan pembimbingan untuk kompetisi {$team->competition->name}.",
            data: [
                'url' => $this->resolveRouteUrl('lecturer.requests.index', [], '/lecturer/advisor-requests'),
                'entity_type' => 'advisor_request',
                'entity_id' => $advisorRequest->id,
            ],
        );

        return $advisorRequest;
    }

    /**
     * Ketua Tim membatalkan pengajuan pembimbingan yang masih PENDING.
     */
    public function cancelRequest(AdvisorRequest $request, User $leader): AdvisorRequest
    {
        /** @var AdvisorRequest $cancelled */
        $cancelled = DB::transaction(function () use ($request): AdvisorRequest {
            /** @var AdvisorRequest $lockedRequest */
            $lockedRequest = AdvisorRequest::query()
                ->whereKey($request->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::PENDING) {
                throw new AdvisorException('Hanya pengajuan pembimbingan berstatus menunggu (PENDING) yang dapat dibatalkan.', 'warning');
            }

            $lockedRequest->update([
                'status' => RequestStatus::CANCELLED,
            ]);

            return $lockedRequest;
        });

        $teamName = $cancelled->team?->name ?? 'tim pengaju';

        $this->notificationService->send(
            user: $cancelled->lecturer_id,
            type: 'advisor_request_cancelled',
            title: "Pengajuan Bimbingan Dibatalkan oleh {$teamName}",
            message: "{$leader->name} membatalkan pengajuan pembimbingan dari tim {$teamName}.",
            data: [
                'url' => $this->resolveRouteUrl('lecturer.requests.index', [], '/lecturer/advisor-requests'),
                'entity_type' => 'advisor_request',
                'entity_id' => $cancelled->id,
            ],
        );

        return $cancelled;
    }

    /**
     * Dosen menerima pengajuan pembimbingan dengan DB::transaction() + Team::lockForUpdate()
     * (BR-19 multi-tim, BR-20 auto-join chat & notifikasi seluruh anggota aktif).
     */
    public function acceptRequest(AdvisorRequest $request, User $lecturer): Team
    {
        // Periksa kedaluwarsa di luar transaksi agar status EXPIRED tetap tersimpan
        if ($request->status === RequestStatus::PENDING && $request->expires_at !== null && $request->expires_at->isPast()) {
            $request->update(['status' => RequestStatus::EXPIRED]);

            throw new AdvisorException('Pengajuan pembimbingan ini telah melewati batas waktu (kedaluwarsa).', 'warning');
        }

        /** @var array{team: Team, recipient_ids: list<int>} $result */
        $result = DB::transaction(function () use ($request, $lecturer): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->whereKey($request->team_id)
                ->with('competition')
                ->lockForUpdate()
                ->firstOrFail();

            /** @var AdvisorRequest $lockedRequest */
            $lockedRequest = AdvisorRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::PENDING) {
                throw new AdvisorException('Pengajuan pembimbingan ini sudah tidak aktif atau telah diproses sebelumnya.', 'warning');
            }

            if ($lockedTeam->status === TeamStatus::COMPLETED) {
                throw new AdvisorException('Tim ini sudah ditandai selesai sehingga pengajuan tidak dapat diterima.');
            }

            if ($lockedTeam->competition->status !== CompetitionStatus::OPEN) {
                throw new AdvisorException(
                    'Pendaftaran kompetisi ini sudah ditutup; pengajuan pembimbingan tidak lagi dapat diterima.'
                );
            }

            if ($lockedTeam->advisor_id !== null) {
                throw new AdvisorException('Tim ini sudah memiliki Dosen Pembimbing aktif.', 'warning');
            }

            // BR-17: Re-validasi syarat minimal anggota di dalam lock sebelum menyetujui bimbingan
            $activeCount = $lockedTeam->activeMembers()->count();
            if ($activeCount < $lockedTeam->min_members) {
                throw new AdvisorException(
                    "Jumlah anggota aktif tim ({$activeCount}) belum mencapai batas minimal ({$lockedTeam->min_members} orang) sehingga pengajuan tidak dapat diterima.",
                    'warning'
                );
            }

            $lockedRequest->update([
                'status' => RequestStatus::ACCEPTED,
            ]);

            // BR-19: Dosen tetap diperbolehkan menerima dan membimbing banyak tim sekaligus
            $lockedTeam->update([
                'advisor_id' => $lecturer->id,
            ]);

            // BR-20: Dosen otomatis ditambahkan ke ruang chat tim
            $this->addToTeamConversation($lockedTeam, $lecturer->id);

            $recipientIds = $lockedTeam->activeMembers()
                ->pluck('user_id')
                ->push($lockedTeam->leader_id)
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            return [
                'team' => $lockedTeam,
                'recipient_ids' => $recipientIds,
            ];
        });

        $team = $result['team'];

        $this->notificationService->sendMany(
            users: $result['recipient_ids'],
            type: 'advisor_request_accepted',
            title: "Dosen Pembimbing Bergabung di {$team->name}",
            message: "{$lecturer->name} telah menerima pengajuan pembimbingan tim {$team->name} dan otomatis masuk ke ruang chat tim.",
            data: [
                'url' => $this->resolveRouteUrl('teams.show', ['team' => $team, 'tab' => 'advisor'], "/teams/{$team->id}?tab=advisor"),
                'entity_type' => 'team',
                'entity_id' => $team->id,
            ],
        );

        return $team;
    }

    /**
     * Dosen menolak pengajuan pembimbingan (alasan opsional maks. 300 karakter).
     */
    public function rejectRequest(AdvisorRequest $request, User $lecturer, ?string $reason = null): AdvisorRequest
    {
        if ($request->status === RequestStatus::PENDING && $request->expires_at !== null && $request->expires_at->isPast()) {
            AdvisorRequest::query()
                ->whereKey($request->id)
                ->where('status', RequestStatus::PENDING->value)
                ->update(['status' => RequestStatus::EXPIRED->value]);

            throw new AdvisorException('Pengajuan pembimbingan ini telah kedaluwarsa.', 'warning');
        }

        $cleanReason = $reason !== null ? trim($reason) : null;
        if ($cleanReason === '') {
            $cleanReason = null;
        }

        /** @var AdvisorRequest $rejected */
        $rejected = DB::transaction(function () use ($request, $cleanReason): AdvisorRequest {
            /** @var AdvisorRequest $lockedRequest */
            $lockedRequest = AdvisorRequest::query()
                ->whereKey($request->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::PENDING) {
                throw new AdvisorException('Pengajuan pembimbingan ini sudah diproses sebelumnya.', 'warning');
            }

            $lockedRequest->update([
                'status' => RequestStatus::REJECTED,
                'rejection_reason' => $cleanReason,
            ]);

            return $lockedRequest;
        });

        if ($rejected->team !== null) {
            $notifMessage = $cleanReason !== null
                ? "{$lecturer->name} menolak pengajuan pembimbingan tim {$rejected->team->name}. Alasan: {$cleanReason}"
                : "{$lecturer->name} menolak pengajuan pembimbingan tim {$rejected->team->name}. Kamu dapat mengajukan ke dosen pembimbing lain.";

            $this->notificationService->send(
                user: $rejected->team->leader_id,
                type: 'advisor_request_rejected',
                title: "Pengajuan Pembimbingan {$rejected->team->name} Ditolak",
                message: $notifMessage,
                data: [
                    'url' => $this->resolveRouteUrl('teams.show', ['team' => $rejected->team, 'tab' => 'advisor'], "/teams/{$rejected->team->id}?tab=advisor"),
                    'entity_type' => 'advisor_request',
                    'entity_id' => $rejected->id,
                ],
            );
        }

        return $rejected;
    }

    /**
     * Ketua Tim melepas Dosen Pembimbing aktif (BR-21: hanya diizinkan saat kompetisi OPEN).
     */
    public function detachByLeader(Team $team, User $leader): Team
    {
        $team->loadMissing('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            throw new AdvisorException('Tim yang sudah ditandai selesai tidak dapat melepas Dosen Pembimbing.');
        }

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            throw new AdvisorException(
                'Pendaftaran kompetisi ini sudah ditutup; Ketua Tim tidak dapat melepas Dosen Pembimbing secara sepihak.'
            );
        }

        /** @var array{team: Team, former_advisor_id: int} $result */
        $result = DB::transaction(function () use ($team): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->whereKey($team->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTeam->advisor_id === null) {
                throw new AdvisorException('Tim ini belum memiliki Dosen Pembimbing aktif.', 'warning');
            }

            $formerAdvisorId = (int) $lockedTeam->advisor_id;

            $lockedTeam->update(['advisor_id' => null]);
            $this->removeFromTeamConversation($lockedTeam, $formerAdvisorId);

            return [
                'team' => $lockedTeam,
                'former_advisor_id' => $formerAdvisorId,
            ];
        });

        $updatedTeam = $result['team'];

        $this->auditLogService->record(
            action: 'advisor.detached_by_leader',
            model: $updatedTeam,
            oldValues: ['advisor_id' => $result['former_advisor_id']],
            newValues: ['advisor_id' => null],
            actor: $leader,
        );

        $this->notificationService->send(
            user: $result['former_advisor_id'],
            type: 'advisor_detached',
            title: "Pembimbingan {$updatedTeam->name} Diakhiri",
            message: "{$leader->name} (Ketua {$updatedTeam->name}) telah melepas status pembimbingan Anda dari tim dan ruang chat tim.",
            data: [
                'url' => $this->resolveRouteUrl('lecturer.teams.index', [], '/lecturer/teams'),
                'entity_type' => 'team',
                'entity_id' => $updatedTeam->id,
            ],
        );

        return $updatedTeam;
    }

    /**
     * Dosen mundur dari pembimbingan tim (BR-21: alasan opsional saat OPEN, WAJIB saat CLOSED; ditolak jika COMPLETED).
     */
    public function resignByLecturer(Team $team, User $lecturer, ?string $reason = null): Team
    {
        $team->loadMissing('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            throw new AdvisorException('Tim yang sudah ditandai selesai (COMPLETED) tidak dapat ditinggalkan.');
        }

        $cleanReason = $reason !== null ? trim($reason) : null;
        if ($cleanReason === '') {
            $cleanReason = null;
        }

        if ($team->competition->status === CompetitionStatus::CLOSED && $cleanReason === null) {
            throw new AdvisorException(
                'Alasan mundur wajib diisi karena pendaftaran kompetisi sudah ditutup (CLOSED).',
                'warning'
            );
        }

        /** @var array{team: Team, recipient_ids: list<int>} $result */
        $result = DB::transaction(function () use ($team, $lecturer): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->whereKey($team->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedTeam->advisor_id !== (int) $lecturer->id) {
                throw new AdvisorException('Anda bukan Dosen Pembimbing aktif pada tim ini.');
            }

            $lockedTeam->update(['advisor_id' => null]);
            $this->removeFromTeamConversation($lockedTeam, $lecturer->id);

            $recipientIds = $lockedTeam->activeMembers()
                ->pluck('user_id')
                ->push($lockedTeam->leader_id)
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            return [
                'team' => $lockedTeam,
                'recipient_ids' => $recipientIds,
            ];
        });

        $updatedTeam = $result['team'];

        $this->auditLogService->record(
            action: 'advisor.resigned',
            model: $updatedTeam,
            oldValues: ['advisor_id' => $lecturer->id],
            newValues: ['advisor_id' => null, 'reason' => $cleanReason],
            actor: $lecturer,
        );

        $notifMessage = $cleanReason !== null
            ? "{$lecturer->name} mundur dari pembimbingan tim {$updatedTeam->name}. Alasan: {$cleanReason}"
            : "{$lecturer->name} mundur dari pembimbingan tim {$updatedTeam->name}.";

        $this->notificationService->sendMany(
            users: $result['recipient_ids'],
            type: 'advisor_resigned',
            title: "Dosen Pembimbing Mundur dari {$updatedTeam->name}",
            message: $notifMessage,
            data: [
                'url' => $this->resolveRouteUrl('teams.show', ['team' => $updatedTeam, 'tab' => 'advisor'], "/teams/{$updatedTeam->id}?tab=advisor"),
                'entity_type' => 'team',
                'entity_id' => $updatedTeam->id,
            ],
        );

        return $updatedTeam;
    }

    private function addToTeamConversation(Team $team, int $userId): void
    {
        $conversation = $team->conversation()->first();

        if ($conversation === null) {
            $conversation = Conversation::query()->create([
                'competition_id' => $team->competition_id,
                'team_id' => $team->id,
            ]);
        }

        ConversationMember::query()->firstOrCreate(
            [
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
            ],
            [
                'joined_at' => now(),
            ],
        );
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

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function resolveRouteUrl(string $name, array $parameters, string $fallback): string
    {
        return Route::has($name) ? route($name, $parameters, false) : $fallback;
    }
}
