<?php

namespace App\Console\Commands;

use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Services\NotificationService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AutoCloseCompetitionsCommand extends Command
{
    protected $signature = 'competitions:auto-close';

    protected $description = 'Tutup otomatis kompetisi OPEN yang melewati registration_end beserta seluruh permintaan PENDING terkait (BR-26, DEC-07).';

    public function handle(NotificationService $notificationService): int
    {
        $dueCompetitionIds = Competition::query()
            ->where('status', CompetitionStatus::OPEN->value)
            ->where('registration_end', '<=', now())
            ->pluck('id');

        if ($dueCompetitionIds->isEmpty()) {
            $this->info('Tidak ada kompetisi yang melewati batas pendaftaran.');

            return self::SUCCESS;
        }

        $closedCount = 0;

        foreach ($dueCompetitionIds as $competitionId) {
            /** @var array{closed: bool, competition_name: string, competition_id: int, join_applicant_ids: list<int>, invitation_user_ids: list<int>, advisor_user_ids: list<int>} $summary */
            $summary = DB::transaction(function () use ($competitionId): array {
                /** @var Competition|null $competition */
                $competition = Competition::query()
                    ->whereKey($competitionId)
                    ->lockForUpdate()
                    ->first();

                if (
                    $competition === null
                    || $competition->status !== CompetitionStatus::OPEN
                    || $competition->registration_end === null
                    || $competition->registration_end->isFuture()
                ) {
                    return [
                        'closed' => false,
                        'competition_name' => '',
                        'competition_id' => (int) $competitionId,
                        'join_applicant_ids' => [],
                        'invitation_user_ids' => [],
                        'advisor_user_ids' => [],
                    ];
                }

                $competition->update([
                    'status' => CompetitionStatus::CLOSED,
                ]);

                $teamIds = $competition->teams()->pluck('id');

                $joinApplicantIds = [];
                $invitationUserIds = [];
                $advisorUserIds = [];

                if ($teamIds->isNotEmpty()) {
                    $pendingJoinRequests = JoinRequest::query()
                        ->whereIn('team_id', $teamIds)
                        ->where('status', RequestStatus::PENDING->value)
                        ->get(['id', 'user_id']);

                    if ($pendingJoinRequests->isNotEmpty()) {
                        $joinApplicantIds = $pendingJoinRequests
                            ->pluck('user_id')
                            ->map(static fn (mixed $id): int => (int) $id)
                            ->unique()
                            ->values()
                            ->all();

                        JoinRequest::query()
                            ->whereIn('id', $pendingJoinRequests->pluck('id'))
                            ->update([
                                'status' => RequestStatus::CANCELLED->value,
                                'cancel_reason' => 'Kompetisi telah ditutup',
                            ]);
                    }

                    // DEC-07: Pending invitations -> EXPIRED (notifikasi ke ketua tim aktif saat ini)
                    $pendingInvitations = Invitation::query()
                        ->whereIn('team_id', $teamIds)
                        ->where('status', RequestStatus::PENDING->value)
                        ->with('team:id,leader_id')
                        ->get(['id', 'team_id', 'sender_id', 'receiver_id']);

                    if ($pendingInvitations->isNotEmpty()) {
                        $invitationUserIds = $pendingInvitations
                            ->flatMap(static fn (Invitation $inv): array => [(int) ($inv->team?->leader_id ?? $inv->sender_id), (int) $inv->receiver_id])
                            ->unique()
                            ->values()
                            ->all();

                        Invitation::query()
                            ->whereIn('id', $pendingInvitations->pluck('id'))
                            ->update([
                                'status' => RequestStatus::EXPIRED->value,
                            ]);
                    }

                    // DEC-07: Pending advisor_requests -> EXPIRED (notifikasi ke ketua tim aktif saat ini)
                    $pendingAdvisorRequests = AdvisorRequest::query()
                        ->whereIn('team_id', $teamIds)
                        ->where('status', RequestStatus::PENDING->value)
                        ->with('team:id,leader_id')
                        ->get(['id', 'team_id', 'sender_id', 'lecturer_id']);

                    if ($pendingAdvisorRequests->isNotEmpty()) {
                        $advisorUserIds = $pendingAdvisorRequests
                            ->flatMap(static fn (AdvisorRequest $req): array => [(int) ($req->team?->leader_id ?? $req->sender_id), (int) $req->lecturer_id])
                            ->unique()
                            ->values()
                            ->all();

                        AdvisorRequest::query()
                            ->whereIn('id', $pendingAdvisorRequests->pluck('id'))
                            ->update([
                                'status' => RequestStatus::EXPIRED->value,
                            ]);
                    }
                }

                return [
                    'closed' => true,
                    'competition_name' => $competition->name,
                    'competition_id' => $competition->id,
                    'join_applicant_ids' => $joinApplicantIds,
                    'invitation_user_ids' => $invitationUserIds,
                    'advisor_user_ids' => $advisorUserIds,
                ];
            });

            if (! $summary['closed']) {
                continue;
            }

            $closedCount++;

            Cache::forget('landing:public_data');
            RecommendationCacheInvalidator::invalidateForCompetition($summary['competition_id']);

            $compUrl = route('competitions.show', $summary['competition_id'], false);

            if ($summary['join_applicant_ids'] !== []) {
                $notificationService->sendMany(
                    users: $summary['join_applicant_ids'],
                    type: 'competition_auto_closed',
                    title: "Kompetisi {$summary['competition_name']} Ditutup",
                    message: "Batas pendaftaran {$summary['competition_name']} telah berakhir. Permintaan gabung tim yang masih menunggu otomatis dibatalkan.",
                    data: [
                        'url' => $compUrl,
                        'entity_type' => 'competition',
                        'entity_id' => $summary['competition_id'],
                    ],
                );
            }

            if ($summary['invitation_user_ids'] !== []) {
                $notificationService->sendMany(
                    users: $summary['invitation_user_ids'],
                    type: 'competition_auto_closed',
                    title: "Undangan di {$summary['competition_name']} Kedaluwarsa",
                    message: "Pendaftaran {$summary['competition_name']} telah ditutup sehingga undangan tim yang belum diproses otomatis kedaluwarsa.",
                    data: [
                        'url' => $compUrl,
                        'entity_type' => 'competition',
                        'entity_id' => $summary['competition_id'],
                    ],
                );
            }

            if ($summary['advisor_user_ids'] !== []) {
                $notificationService->sendMany(
                    users: $summary['advisor_user_ids'],
                    type: 'competition_auto_closed',
                    title: "Pengajuan Pembimbingan {$summary['competition_name']} Kedaluwarsa",
                    message: "Pendaftaran {$summary['competition_name']} telah ditutup sehingga pengajuan dosen pembimbing yang menunggu otomatis kedaluwarsa.",
                    data: [
                        'url' => $compUrl,
                        'entity_type' => 'competition',
                        'entity_id' => $summary['competition_id'],
                    ],
                );
            }
        }

        $this->info("Berhasil menutup {$closedCount} kompetisi yang melewati batas waktu.");

        return self::SUCCESS;
    }
}
