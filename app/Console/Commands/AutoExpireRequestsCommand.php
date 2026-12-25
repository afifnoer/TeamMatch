<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Models\AdvisorRequest;
use App\Models\Invitation;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class AutoExpireRequestsCommand extends Command
{
    protected $signature = 'requests:auto-expire';

    protected $description = 'Tandai otomatis undangan tim dan pengajuan dosen PENDING yang melewati expires_at menjadi EXPIRED.';

    public function handle(NotificationService $notificationService): int
    {
        $now = now();
        $expiredInvitationsCount = 0;
        $expiredAdvisorRequestsCount = 0;

        $expiredInvitations = Invitation::query()
            ->where('status', RequestStatus::PENDING->value)
            ->where('expires_at', '<=', $now)
            ->with(['team:id,name,leader_id', 'receiver:id,name'])
            ->get();

        foreach ($expiredInvitations as $invitation) {
            $updated = Invitation::query()
                ->whereKey($invitation->id)
                ->where('status', RequestStatus::PENDING->value)
                ->update(['status' => RequestStatus::EXPIRED->value]);

            if ($updated === 0) {
                continue;
            }

            $expiredInvitationsCount++;

            $teamName = $invitation->team?->name ?? 'tim Anda';
            $receiverName = $invitation->receiver?->name ?? 'kandidat';

            $notificationService->send(
                user: $invitation->team?->leader_id ?? $invitation->sender_id,
                type: 'invitation_expired',
                title: "Undangan ke {$receiverName} Kedaluwarsa",
                message: "Undangan bergabung ke {$teamName} untuk {$receiverName} tidak direspons hingga batas waktu berakhir.",
                data: [
                    'url' => route('teams.show', ['team' => $invitation->team_id, 'tab' => 'recruitment'], false),
                    'entity_type' => 'invitation',
                    'entity_id' => $invitation->id,
                ],
            );
        }

        $expiredAdvisorRequests = AdvisorRequest::query()
            ->where('status', RequestStatus::PENDING->value)
            ->where('expires_at', '<=', $now)
            ->with(['team:id,name,leader_id', 'lecturer:id,name'])
            ->get();

        foreach ($expiredAdvisorRequests as $advisorRequest) {
            $updated = AdvisorRequest::query()
                ->whereKey($advisorRequest->id)
                ->where('status', RequestStatus::PENDING->value)
                ->update(['status' => RequestStatus::EXPIRED->value]);

            if ($updated === 0) {
                continue;
            }

            $expiredAdvisorRequestsCount++;

            $teamName = $advisorRequest->team?->name ?? 'tim Anda';
            $lecturerName = $advisorRequest->lecturer?->name ?? 'dosen tujuan';

            $notificationService->send(
                user: $advisorRequest->team?->leader_id ?? $advisorRequest->sender_id,
                type: 'advisor_request_expired',
                title: "Pengajuan Pembimbingan ke {$lecturerName} Kedaluwarsa",
                message: "Pengajuan pembimbingan tim {$teamName} kepada {$lecturerName} telah melewati batas waktu. Anda dapat mengajukan kembali ke dosen lain.",
                data: [
                    'url' => route('teams.show', ['team' => $advisorRequest->team_id, 'tab' => 'advisor'], false),
                    'entity_type' => 'advisor_request',
                    'entity_id' => $advisorRequest->id,
                ],
            );
        }

        $this->info("Kedaluwarsa otomatis: {$expiredInvitationsCount} undangan, {$expiredAdvisorRequestsCount} pengajuan dosen.");

        return self::SUCCESS;
    }
}
