<?php

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Exceptions\RecruitmentException;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RecruitmentService
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Mahasiswa mengirim permintaan gabung ke tim (JoinRequest — BR-01, BR-03, BR-04, BR-13, DEC-13).
     */
    public function createJoinRequest(
        User $student,
        Team $team,
        ?int $requirementId,
        ?string $message = null,
    ): JoinRequest {
        if (! $student->isStudent()) {
            throw new RecruitmentException('Hanya akun mahasiswa yang dapat mengirim permintaan gabung tim.');
        }

        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        if ((int) ($student->studentProfile?->profile_completion ?? 0) < $minCompletion) {
            throw new RecruitmentException(
                "Lengkapi profilmu hingga minimal {$minCompletion}% terlebih dahulu untuk melanjutkan.",
                'warning'
            );
        }

        $team->loadMissing('competition');

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            throw new RecruitmentException(
                'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.'
            );
        }

        if ($team->status !== TeamStatus::OPEN) {
            throw new RecruitmentException('Tim ini sedang tidak membuka rekrutmen anggota baru.');
        }

        // BR-03: Ketua tim tidak boleh melamar ke timnya sendiri
        if ($team->leader_id === $student->id) {
            throw new RecruitmentException('Kamu adalah Ketua Tim ini dan tidak dapat melamar ke tim sendiri.', 'warning');
        }

        // BR-01: Belum boleh menjadi anggota aktif di tim mana pun pada kompetisi yang sama
        $alreadyActiveInCompetition = TeamMember::query()
            ->where('user_id', $student->id)
            ->where('competition_id', $team->competition_id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->exists();

        if ($alreadyActiveInCompetition) {
            throw new RecruitmentException('Kamu sudah tergabung aktif di tim lain pada kompetisi ini.');
        }

        // BR-04: Tidak boleh ada permintaan PENDING duplikat ke tim yang sama
        $hasPending = JoinRequest::query()
            ->where('team_id', $team->id)
            ->where('user_id', $student->id)
            ->where('status', RequestStatus::PENDING->value)
            ->exists();

        if ($hasPending) {
            throw new RecruitmentException(
                'Kamu sudah memiliki permintaan gabung yang sedang menunggu persetujuan pada tim ini.',
                'warning'
            );
        }

        $activeCount = $team->activeMembers()->count();
        if ($activeCount >= $team->max_members) {
            throw new RecruitmentException('Kuota tim sudah penuh dan tidak dapat menerima anggota baru.');
        }

        [$resolvedRequirementId, $resolvedRoleName] = $this->resolveTargetRequirement($team, $requirementId, $activeCount);

        $cleanMessage = $message !== null ? trim($message) : null;
        if ($cleanMessage === '') {
            $cleanMessage = null;
        }

        try {
            $joinRequest = JoinRequest::query()->create([
                'team_id' => $team->id,
                'user_id' => $student->id,
                'team_requirement_id' => $resolvedRequirementId,
                'role_name' => $resolvedRoleName,
                'message' => $cleanMessage,
                'status' => RequestStatus::PENDING,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new RecruitmentException(
                'Kamu sudah memiliki permintaan gabung yang sedang menunggu persetujuan pada tim ini.',
                'warning'
            );
        }

        $this->notificationService->send(
            user: $team->leader_id,
            type: 'join_request_received',
            title: "Lamaran Baru untuk {$team->name}",
            message: "{$student->name} melamar posisi {$resolvedRoleName} pada tim {$team->name}.",
            data: [
                'url' => route('teams.show', ['team' => $team, 'tab' => 'recruitment'], false),
                'entity_type' => 'join_request',
                'entity_id' => $joinRequest->id,
            ],
        );

        return $joinRequest;
    }

    /**
     * Pemohon membatalkan permintaan gabung yang masih PENDING.
     */
    public function cancelJoinRequest(JoinRequest $joinRequest, User $student): JoinRequest
    {
        /** @var JoinRequest $cancelled */
        $cancelled = DB::transaction(function () use ($joinRequest): JoinRequest {
            /** @var JoinRequest $lockedRequest */
            $lockedRequest = JoinRequest::query()
                ->whereKey($joinRequest->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::PENDING) {
                throw new RecruitmentException('Hanya permintaan gabung berstatus menunggu (PENDING) yang dapat dibatalkan.', 'warning');
            }

            $lockedRequest->update([
                'status' => RequestStatus::CANCELLED,
                'cancel_reason' => 'Dibatalkan oleh pemohon',
            ]);

            return $lockedRequest;
        });

        if ($cancelled->team) {
            $this->notificationService->send(
                user: $cancelled->team->leader_id,
                type: 'join_request_cancelled',
                title: "Lamaran Dibatalkan di {$cancelled->team->name}",
                message: "{$student->name} membatalkan permintaan gabung untuk posisi {$cancelled->role_name}.",
                data: [
                    'url' => route('teams.show', ['team' => $cancelled->team, 'tab' => 'recruitment'], false),
                    'entity_type' => 'join_request',
                    'entity_id' => $cancelled->id,
                ],
            );
        }

        return $cancelled;
    }

    /**
     * Ketua Tim menolak permintaan gabung yang masih PENDING.
     */
    public function rejectJoinRequest(JoinRequest $joinRequest, User $leader): JoinRequest
    {
        /** @var JoinRequest $rejected */
        $rejected = DB::transaction(function () use ($joinRequest): JoinRequest {
            /** @var JoinRequest $lockedRequest */
            $lockedRequest = JoinRequest::query()
                ->whereKey($joinRequest->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::PENDING) {
                throw new RecruitmentException('Permintaan gabung ini sudah diproses sebelumnya.', 'warning');
            }

            $lockedRequest->update([
                'status' => RequestStatus::REJECTED,
            ]);

            return $lockedRequest;
        });

        $teamName = $rejected->team?->name ?? 'tim tujuan';

        $this->notificationService->send(
            user: $rejected->user_id,
            type: 'join_request_rejected',
            title: "Lamaran ke {$teamName} Ditolak",
            message: "Ketua Tim {$teamName} menolak permintaan gabung kamu untuk posisi {$rejected->role_name}.",
            data: [
                'url' => route('recruitment.index', ['tab' => 'applications'], false),
                'entity_type' => 'join_request',
                'entity_id' => $rejected->id,
            ],
        );

        return $rejected;
    }

    /**
     * Ketua Tim menerima permintaan gabung dengan DB::transaction() + Team::lockForUpdate()
     * (BR-01, BR-05, BR-09 Auto-Full, BR-13, BR-16 Auto-Cancel).
     */
    public function acceptJoinRequest(JoinRequest $joinRequest, User $leader): TeamMember
    {
        $affectedNotifications = [];

        /** @var array{member: TeamMember, team: Team, applicant: User, role_name: string} $result */
        $result = DB::transaction(function () use ($joinRequest, &$affectedNotifications): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->whereKey($joinRequest->team_id)
                ->with('competition')
                ->lockForUpdate()
                ->firstOrFail();

            /** @var JoinRequest $lockedRequest */
            $lockedRequest = JoinRequest::query()
                ->whereKey($joinRequest->id)
                ->with('user')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== RequestStatus::PENDING) {
                throw new RecruitmentException('Permintaan gabung ini sudah diproses sebelumnya.', 'warning');
            }

            if ($lockedTeam->competition->status !== CompetitionStatus::OPEN) {
                throw new RecruitmentException(
                    'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.'
                );
            }

            if ($lockedTeam->status !== TeamStatus::OPEN) {
                throw new RecruitmentException('Status tim saat ini tidak membuka penerimaan anggota baru.');
            }

            // BR-05 & BR-09: Re-validasi kuota tim di bawah row lock
            $activeCount = $lockedTeam->activeMembers()->count();
            if ($activeCount >= $lockedTeam->max_members) {
                throw new RecruitmentException('Kuota tim sudah penuh dan tidak dapat menerima anggota baru.');
            }

            // BR-13: Re-validasi kuota posisi bila melamar ke posisi spesifik
            $resolvedRequirementId = $lockedRequest->team_requirement_id;
            $resolvedRoleName = $lockedRequest->role_name;

            if ($resolvedRequirementId !== null) {
                /** @var TeamRequirement|null $requirement */
                $requirement = $lockedTeam->requirements()
                    ->whereKey($resolvedRequirementId)
                    ->first();

                if ($requirement !== null) {
                    if ($requirement->activeMembers()->count() >= $requirement->quota) {
                        throw new RecruitmentException("Kuota posisi \"{$requirement->role_name}\" sudah terpenuhi.");
                    }
                    $resolvedRoleName = $requirement->role_name;
                } else {
                    $resolvedRequirementId = null;
                }
            }

            // BR-01: Re-validasi pemohon belum menjadi anggota aktif di lomba yang sama
            $alreadyActiveInCompetition = TeamMember::query()
                ->where('user_id', $lockedRequest->user_id)
                ->where('competition_id', $lockedTeam->competition_id)
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->exists();

            if ($alreadyActiveInCompetition) {
                throw new RecruitmentException('Pemohon sudah tergabung aktif di tim lain pada kompetisi ini.');
            }

            $lockedRequest->update([
                'status' => RequestStatus::ACCEPTED,
            ]);

            try {
                $member = TeamMember::query()->create([
                    'team_id' => $lockedTeam->id,
                    'competition_id' => $lockedTeam->competition_id,
                    'user_id' => $lockedRequest->user_id,
                    'team_requirement_id' => $resolvedRequirementId,
                    'role_name' => $resolvedRoleName,
                    'status' => TeamMemberStatus::ACTIVE,
                    'joined_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new RecruitmentException('Pemohon sudah tergabung aktif di tim lain pada kompetisi ini.');
            }

            $this->addToTeamConversation($lockedTeam, $lockedRequest->user_id);

            // BR-09: Auto-Full tepat saat active_members == max_members
            if (($activeCount + 1) >= $lockedTeam->max_members) {
                $lockedTeam->update(['status' => TeamStatus::FULL]);
            }

            // BR-16: Auto-Cancel seluruh pending join_requests & invitations lain milik user di kompetisi sama
            $affectedNotifications = $this->autoCancelOtherPendingInSameCompetition(
                user: $lockedRequest->user,
                acceptedTeam: $lockedTeam,
                excludeJoinRequestId: $lockedRequest->id,
                excludeInvitationId: null,
            );

            return [
                'member' => $member,
                'team' => $lockedTeam,
                'applicant' => $lockedRequest->user,
                'role_name' => $resolvedRoleName,
            ];
        });

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($result['team']);
        RecommendationCacheInvalidator::invalidateForUser($result['applicant']->id);

        $this->notificationService->send(
            user: $result['applicant']->id,
            type: 'join_request_accepted',
            title: "Selamat! Kamu Diterima di {$result['team']->name}",
            message: "Permintaan gabung kamu untuk posisi {$result['role_name']} di {$result['team']->name} telah diterima. Kamu otomatis tergabung ke ruang chat tim.",
            data: [
                'url' => route('teams.show', $result['team'], false),
                'entity_type' => 'team',
                'entity_id' => $result['team']->id,
            ],
        );

        $this->dispatchAutoCancelNotifications($affectedNotifications);

        return $result['member'];
    }

    /**
     * Ketua Tim mengirim undangan ke mahasiswa kandidat (SR-04, BR-06, BR-07, BR-13, DEC-17).
     */
    public function createInvitation(
        User $leader,
        Team $team,
        User $receiver,
        ?int $requirementId,
        ?string $message = null,
        ?int $expiresInDays = null,
    ): Invitation {
        // SR-04 komponen 1 & 2: sender adalah ketua pemilik tim
        if (! $leader->isStudent() || $team->leader_id !== $leader->id) {
            throw new RecruitmentException('Anda tidak memiliki izin untuk mengirim undangan atas nama tim ini.');
        }

        // SR-04 komponen 3 & BR-06: receiver adalah mahasiswa aktif & bukan diri sendiri
        if (! $receiver->isStudent() || ! $receiver->is_active) {
            throw new RecruitmentException('Penerima undangan harus merupakan akun mahasiswa aktif.');
        }

        if ($receiver->id === $leader->id) {
            throw new RecruitmentException('Ketua Tim tidak dapat mengundang diri sendiri.', 'warning');
        }

        $team->loadMissing('competition');

        // SR-04 komponen 4 & BR-26: kompetisi wajib OPEN
        if ($team->competition->status !== CompetitionStatus::OPEN) {
            throw new RecruitmentException(
                'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.'
            );
        }

        if ($team->status !== TeamStatus::OPEN) {
            throw new RecruitmentException('Tim harus berstatus terbuka (OPEN) untuk mengirim undangan baru.');
        }

        $activeCount = $team->activeMembers()->count();
        if ($activeCount >= $team->max_members) {
            throw new RecruitmentException('Kuota tim sudah penuh dan tidak dapat mengirim undangan baru.');
        }

        // BR-07 & DEC-17: profil penerima >= 70%, availability_status != NOT_AVAILABLE, belum aktif di lomba sama
        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        $receiverProfile = $receiver->studentProfile;

        if ($receiverProfile === null || (int) $receiverProfile->profile_completion < $minCompletion) {
            throw new RecruitmentException(
                "Kandidat belum melengkapi profil minimal {$minCompletion}% sehingga belum dapat diundang.",
                'warning'
            );
        }

        if ($receiverProfile->availability_status === AvailabilityStatus::NOT_AVAILABLE) {
            throw new RecruitmentException(
                'Kandidat sedang mengatur status ketersediaan Tidak Tersedia (NOT_AVAILABLE) dan tidak dapat diundang.',
                'warning'
            );
        }

        $receiverActiveInCompetition = TeamMember::query()
            ->where('user_id', $receiver->id)
            ->where('competition_id', $team->competition_id)
            ->where('status', TeamMemberStatus::ACTIVE->value)
            ->exists();

        if ($receiverActiveInCompetition) {
            throw new RecruitmentException('Kandidat sudah tergabung aktif di tim lain pada kompetisi ini.');
        }

        // Lazy-expire undangan PENDING yang sudah melewati expires_at agar ketua dapat mengundang ulang segera
        Invitation::query()
            ->where('team_id', $team->id)
            ->where('receiver_id', $receiver->id)
            ->where('status', RequestStatus::PENDING->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => RequestStatus::EXPIRED->value]);

        $hasPendingInvitation = Invitation::query()
            ->where('team_id', $team->id)
            ->where('receiver_id', $receiver->id)
            ->where('status', RequestStatus::PENDING->value)
            ->exists();

        if ($hasPendingInvitation) {
            throw new RecruitmentException(
                'Undangan untuk kandidat ini pada tim yang sama masih berstatus menunggu.',
                'warning'
            );
        }

        [$resolvedRequirementId, $resolvedRoleName] = $this->resolveTargetRequirement($team, $requirementId, $activeCount);

        $defaultDays = (int) config('teammatch.default_invitation_expiry_days', 3);
        $maxDays = (int) config('teammatch.max_invitation_expiry_days', 14);
        $days = max(1, min($maxDays, $expiresInDays ?? $defaultDays));

        // Potong expires_at agar tidak melewati batas akhir pendaftaran kompetisi
        $candidateExpiry = now()->addDays($days);
        $competitionEnd = $team->competition->registration_end;
        $expiresAt = ($competitionEnd !== null && $candidateExpiry->greaterThan($competitionEnd))
            ? $competitionEnd
            : $candidateExpiry;

        $cleanMessage = $message !== null ? trim($message) : null;
        if ($cleanMessage === '') {
            $cleanMessage = null;
        }

        try {
            $invitation = Invitation::query()->create([
                'team_id' => $team->id,
                'sender_id' => $leader->id,
                'receiver_id' => $receiver->id,
                'team_requirement_id' => $resolvedRequirementId,
                'role_name' => $resolvedRoleName,
                'message' => $cleanMessage,
                'status' => RequestStatus::PENDING,
                'expires_at' => $expiresAt,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new RecruitmentException(
                'Undangan untuk kandidat ini pada tim yang sama masih berstatus menunggu.',
                'warning'
            );
        }

        $this->notificationService->send(
            user: $receiver->id,
            type: 'invitation_received',
            title: "Undangan Bergabung dari {$team->name}",
            message: "{$leader->name} mengundang kamu bergabung sebagai {$resolvedRoleName} di {$team->name} ({$team->competition->name}).",
            data: [
                'url' => route('recruitment.index', ['tab' => 'invitations'], false),
                'entity_type' => 'invitation',
                'entity_id' => $invitation->id,
            ],
        );

        return $invitation;
    }

    /**
     * Ketua Tim membatalkan undangan yang masih PENDING.
     */
    public function cancelInvitation(Invitation $invitation, User $leader): Invitation
    {
        /** @var Invitation $cancelled */
        $cancelled = DB::transaction(function () use ($invitation): Invitation {
            /** @var Invitation $lockedInvitation */
            $lockedInvitation = Invitation::query()
                ->whereKey($invitation->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvitation->status !== RequestStatus::PENDING) {
                throw new RecruitmentException('Hanya undangan berstatus menunggu (PENDING) yang dapat dibatalkan.', 'warning');
            }

            $lockedInvitation->update([
                'status' => RequestStatus::CANCELLED,
            ]);

            return $lockedInvitation;
        });

        $teamName = $cancelled->team?->name ?? 'tim pengundang';

        $this->notificationService->send(
            user: $cancelled->receiver_id,
            type: 'invitation_cancelled',
            title: "Undangan dari {$teamName} Dibatalkan",
            message: "Ketua Tim {$teamName} membatalkan undangan untuk posisi {$cancelled->role_name}.",
            data: [
                'url' => route('recruitment.index', ['tab' => 'invitations'], false),
                'entity_type' => 'invitation',
                'entity_id' => $cancelled->id,
            ],
        );

        return $cancelled;
    }

    /**
     * Penerima menolak undangan yang masih PENDING.
     */
    public function rejectInvitation(Invitation $invitation, User $receiver): Invitation
    {
        if ($invitation->status === RequestStatus::PENDING && $invitation->expires_at !== null && $invitation->expires_at->isPast()) {
            Invitation::query()
                ->whereKey($invitation->id)
                ->where('status', RequestStatus::PENDING->value)
                ->update(['status' => RequestStatus::EXPIRED->value]);

            throw new RecruitmentException('Undangan ini telah kedaluwarsa.', 'warning');
        }

        /** @var Invitation $rejected */
        $rejected = DB::transaction(function () use ($invitation): Invitation {
            /** @var Invitation $lockedInvitation */
            $lockedInvitation = Invitation::query()
                ->whereKey($invitation->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvitation->status !== RequestStatus::PENDING) {
                throw new RecruitmentException('Undangan ini sudah diproses sebelumnya.', 'warning');
            }

            $lockedInvitation->update([
                'status' => RequestStatus::REJECTED,
            ]);

            return $lockedInvitation;
        });

        if ($rejected->team) {
            $this->notificationService->send(
                user: $rejected->team->leader_id,
                type: 'invitation_rejected',
                title: "Undangan Ditolak di {$rejected->team->name}",
                message: "{$receiver->name} menolak undangan untuk posisi {$rejected->role_name}.",
                data: [
                    'url' => route('teams.show', ['team' => $rejected->team, 'tab' => 'recruitment'], false),
                    'entity_type' => 'invitation',
                    'entity_id' => $rejected->id,
                ],
            );
        }

        return $rejected;
    }

    /**
     * Penerima menyetujui undangan dengan DB::transaction() + Team::lockForUpdate()
     * (AC-08.2 expired guard, BR-08, BR-09 Auto-Full, BR-13, BR-16 Auto-Cancel).
     */
    public function acceptInvitation(Invitation $invitation, User $receiver): TeamMember
    {
        // AC-08.2: Periksa kedaluwarsa di luar transaksi agar perubahan status -> EXPIRED tetap tersimpan (tidak di-rollback)
        if ($invitation->status === RequestStatus::PENDING && $invitation->expires_at !== null && $invitation->expires_at->isPast()) {
            $invitation->update(['status' => RequestStatus::EXPIRED]);

            throw new RecruitmentException('Undangan ini telah melewati batas waktu (kedaluwarsa) dan tidak dapat diterima.', 'warning');
        }

        $minCompletion = (int) config('teammatch.profile_completion_min', 70);
        if ((int) ($receiver->studentProfile?->profile_completion ?? 0) < $minCompletion) {
            throw new RecruitmentException(
                "Lengkapi profilmu hingga minimal {$minCompletion}% terlebih dahulu untuk melanjutkan.",
                'warning'
            );
        }

        $affectedNotifications = [];

        /** @var array{member: TeamMember, team: Team, role_name: string} $result */
        $result = DB::transaction(function () use ($invitation, $receiver, &$affectedNotifications): array {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()
                ->whereKey($invitation->team_id)
                ->with('competition')
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Invitation $lockedInvitation */
            $lockedInvitation = Invitation::query()
                ->whereKey($invitation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvitation->status !== RequestStatus::PENDING) {
                throw new RecruitmentException('Undangan ini sudah tidak aktif atau telah diproses sebelumnya.', 'warning');
            }

            if ($lockedTeam->competition->status !== CompetitionStatus::OPEN) {
                throw new RecruitmentException(
                    'Pendaftaran kompetisi ini sudah ditutup; pembuatan tim dan rekrutmen tidak lagi tersedia.'
                );
            }

            if ($lockedTeam->status !== TeamStatus::OPEN) {
                throw new RecruitmentException('Tim ini saat ini tidak membuka penerimaan anggota baru.');
            }

            // BR-05 & BR-09: Re-validasi kuota tim
            $activeCount = $lockedTeam->activeMembers()->count();
            if ($activeCount >= $lockedTeam->max_members) {
                throw new RecruitmentException('Kuota tim sudah penuh dan tidak dapat menerima anggota baru.');
            }

            // BR-13: Re-validasi kuota posisi
            $resolvedRequirementId = $lockedInvitation->team_requirement_id;
            $resolvedRoleName = $lockedInvitation->role_name;

            if ($resolvedRequirementId !== null) {
                /** @var TeamRequirement|null $requirement */
                $requirement = $lockedTeam->requirements()
                    ->whereKey($resolvedRequirementId)
                    ->first();

                if ($requirement !== null) {
                    if ($requirement->activeMembers()->count() >= $requirement->quota) {
                        throw new RecruitmentException("Kuota posisi \"{$requirement->role_name}\" sudah terpenuhi.");
                    }
                    $resolvedRoleName = $requirement->role_name;
                } else {
                    $resolvedRequirementId = null;
                }
            }

            // BR-08: Penerima belum boleh aktif di tim lain pada kompetisi yang sama
            $alreadyActiveInCompetition = TeamMember::query()
                ->where('user_id', $receiver->id)
                ->where('competition_id', $lockedTeam->competition_id)
                ->where('status', TeamMemberStatus::ACTIVE->value)
                ->exists();

            if ($alreadyActiveInCompetition) {
                throw new RecruitmentException('Kamu sudah tergabung aktif di tim lain pada kompetisi ini.');
            }

            $lockedInvitation->update([
                'status' => RequestStatus::ACCEPTED,
            ]);

            try {
                $member = TeamMember::query()->create([
                    'team_id' => $lockedTeam->id,
                    'competition_id' => $lockedTeam->competition_id,
                    'user_id' => $receiver->id,
                    'team_requirement_id' => $resolvedRequirementId,
                    'role_name' => $resolvedRoleName,
                    'status' => TeamMemberStatus::ACTIVE,
                    'joined_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new RecruitmentException('Kamu sudah tergabung aktif di tim lain pada kompetisi ini.');
            }

            $this->addToTeamConversation($lockedTeam, $receiver->id);

            // BR-09: Auto-Full tepat saat active_members == max_members
            if (($activeCount + 1) >= $lockedTeam->max_members) {
                $lockedTeam->update(['status' => TeamStatus::FULL]);
            }

            // BR-16: Auto-Cancel seluruh pending join_requests & invitations lain milik user di kompetisi sama
            $affectedNotifications = $this->autoCancelOtherPendingInSameCompetition(
                user: $receiver,
                acceptedTeam: $lockedTeam,
                excludeJoinRequestId: null,
                excludeInvitationId: $lockedInvitation->id,
            );

            return [
                'member' => $member,
                'team' => $lockedTeam,
                'role_name' => $resolvedRoleName,
            ];
        });

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForTeam($result['team']);
        RecommendationCacheInvalidator::invalidateForUser($receiver->id);

        $this->notificationService->send(
            user: $result['team']->leader_id,
            type: 'invitation_accepted',
            title: "{$receiver->name} Bergabung ke {$result['team']->name}",
            message: "{$receiver->name} menerima undangan untuk posisi {$result['role_name']} dan telah otomatis masuk ke ruang chat tim.",
            data: [
                'url' => route('teams.show', ['team' => $result['team'], 'tab' => 'overview'], false),
                'entity_type' => 'team',
                'entity_id' => $result['team']->id,
            ],
        );

        $this->dispatchAutoCancelNotifications($affectedNotifications);

        return $result['member'];
    }

    /**
     * Resolusi posisi target sesuai BR-13 & DEC-13.
     *
     * @return array{0: ?int, 1: string}
     */
    private function resolveTargetRequirement(Team $team, ?int $requirementId, int $activeCount): array
    {
        $requirements = $team->requirements()->withCount('activeMembers')->get();

        if ($requirementId !== null) {
            /** @var TeamRequirement|null $requirement */
            $requirement = $requirements->firstWhere('id', $requirementId);

            if ($requirement === null) {
                throw new RecruitmentException('Posisi target tidak ditemukan pada tim ini.');
            }

            if ((int) $requirement->active_members_count >= $requirement->quota) {
                throw new RecruitmentException("Kuota posisi \"{$requirement->role_name}\" sudah terpenuhi.");
            }

            return [$requirement->id, $requirement->role_name];
        }

        // DEC-13: Opsi "Anggota Umum" (NULL) hanya boleh jika:
        // (1) Tim belum punya posisi spesifik sama sekali, ATAU
        // (2) Semua posisi spesifik sudah penuh sementara masih ada sisa slot umum (active < max & SUM(quota) < max - 1)
        if ($requirements->isEmpty()) {
            return [null, 'Anggota Umum'];
        }

        $hasAnyOpenRequirement = $requirements->contains(
            static fn (TeamRequirement $req): bool => (int) $req->active_members_count < $req->quota
        );

        $totalQuota = (int) $requirements->sum('quota');
        $hasGeneralSlotOverflow = ! $hasAnyOpenRequirement
            && $activeCount < $team->max_members
            && $totalQuota < max(0, $team->max_members - 1);

        if ($hasGeneralSlotOverflow) {
            return [null, 'Anggota Umum'];
        }

        throw new RecruitmentException('Silakan pilih posisi target yang masih memiliki sisa kuota pada tim ini.');
    }

    private function addToTeamConversation(Team $team, int $userId): void
    {
        $conversation = $team->conversation()->first();

        if ($conversation === null) {
            $conversation = Conversation::query()->firstOrCreate(
                ['team_id' => $team->id],
                ['competition_id' => $team->competition_id]
            );
        }

        ConversationMember::query()->firstOrCreate(
            [
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
            ],
            [
                'joined_at' => now(),
            ]
        );
    }

    /**
     * BR-16 & AC-07.3: Batalkan seluruh join_requests & invitations PENDING lain milik user
     * pada kompetisi yang sama (tanpa menyentuh kompetisi berbeda).
     *
     * @return list<array{leader_id: int, team_id: int, team_name: string, student_name: string, kind: string}>
     */
    public function autoCancelOtherPendingInSameCompetition(
        User $user,
        Team $acceptedTeam,
        ?int $excludeJoinRequestId,
        ?int $excludeInvitationId,
    ): array {
        $affected = [];
        $competitionId = $acceptedTeam->competition_id;
        $cancelReason = "Otomatis dibatalkan karena diterima di {$acceptedTeam->name}";

        $otherJoinRequests = JoinRequest::query()
            ->where('user_id', $user->id)
            ->where('status', RequestStatus::PENDING->value)
            ->when($excludeJoinRequestId !== null, static fn ($q) => $q->whereKeyNot($excludeJoinRequestId))
            ->whereHas('team', static fn ($q) => $q->where('competition_id', $competitionId))
            ->with('team:id,leader_id,name')
            ->get();

        foreach ($otherJoinRequests as $otherRequest) {
            $otherRequest->update([
                'status' => RequestStatus::CANCELLED,
                'cancel_reason' => $cancelReason,
            ]);

            if ($otherRequest->team && $otherRequest->team->id !== $acceptedTeam->id) {
                $affected[] = [
                    'leader_id' => $otherRequest->team->leader_id,
                    'team_id' => $otherRequest->team->id,
                    'team_name' => $otherRequest->team->name,
                    'student_name' => $user->name,
                    'kind' => 'join_request',
                ];
            }
        }

        $otherInvitations = Invitation::query()
            ->where('receiver_id', $user->id)
            ->where('status', RequestStatus::PENDING->value)
            ->when($excludeInvitationId !== null, static fn ($q) => $q->whereKeyNot($excludeInvitationId))
            ->whereHas('team', static fn ($q) => $q->where('competition_id', $competitionId))
            ->with('team:id,leader_id,name')
            ->get();

        foreach ($otherInvitations as $otherInvitation) {
            $otherInvitation->update([
                'status' => RequestStatus::CANCELLED,
            ]);

            if ($otherInvitation->team && $otherInvitation->team->id !== $acceptedTeam->id) {
                $affected[] = [
                    'leader_id' => $otherInvitation->team->leader_id,
                    'team_id' => $otherInvitation->team->id,
                    'team_name' => $otherInvitation->team->name,
                    'student_name' => $user->name,
                    'kind' => 'invitation',
                ];
            }
        }

        return $affected;
    }

    /**
     * @param  list<array{leader_id: int, team_id: int, team_name: string, student_name: string, kind: string}>  $affectedNotifications
     */
    public function dispatchAutoCancelNotifications(array $affectedNotifications): void
    {
        foreach ($affectedNotifications as $item) {
            $label = $item['kind'] === 'join_request' ? 'Lamaran' : 'Undangan';

            $this->notificationService->send(
                user: $item['leader_id'],
                type: 'recruitment_auto_cancelled',
                title: "{$label} Otomatis Dibatalkan di {$item['team_name']}",
                message: "{$label} terkait {$item['student_name']} pada {$item['team_name']} otomatis dibatalkan karena yang bersangkutan telah bergabung ke tim lain pada kompetisi yang sama.",
                data: [
                    'url' => route('teams.show', ['team' => $item['team_id'], 'tab' => 'recruitment'], false),
                    'entity_type' => 'team',
                    'entity_id' => $item['team_id'],
                ],
            );
        }
    }
}
