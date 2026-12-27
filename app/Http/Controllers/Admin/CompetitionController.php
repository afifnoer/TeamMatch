<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExtendCompetitionRequest;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CompetitionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Manajemen seluruh kompetisi (GET /admin/competitions).
     */
    public function index(Request $request): View
    {
        $rawStatus = $request->query('status', '');
        $rawVerified = $request->query('is_verified', '');
        $rawSearch = $request->query('q', '');

        $status = is_string($rawStatus) ? strtoupper(trim($rawStatus)) : '';
        $verified = is_string($rawVerified) ? trim($rawVerified) : '';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $query = Competition::query()
            ->with('creator:id,name,role')
            ->withCount('teams')
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if (in_array($status, [CompetitionStatus::OPEN->value, CompetitionStatus::CLOSED->value], true)) {
            $query->where('status', $status);
        }

        if ($verified === '1' || $verified === '0') {
            $query->where('is_verified', $verified === '1');
        }

        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(static function ($nested) use ($pattern): void {
                $nested->where('name', 'ilike', $pattern)
                    ->orWhere('organizer', 'ilike', $pattern)
                    ->orWhere('competition_type', 'ilike', $pattern);
            });
        }

        $competitions = $query->paginate(15)->withQueryString();

        return view('admin.competitions.index', [
            'competitions' => $competitions,
            'filters' => [
                'status' => $status,
                'is_verified' => $verified,
                'q' => $search,
            ],
        ]);
    }

    /**
     * Toggle lencana Terverifikasi (PATCH /admin/competitions/{competition}/verify).
     */
    public function verify(Request $request, Competition $competition): RedirectResponse
    {
        $oldVerified = (bool) $competition->is_verified;
        $newVerified = ! $oldVerified;

        $competition->update([
            'is_verified' => $newVerified,
        ]);

        $this->auditLogService->record(
            action: $newVerified ? 'admin.competition.verified' : 'admin.competition.unverified',
            model: $competition,
            oldValues: ['is_verified' => $oldVerified],
            newValues: ['is_verified' => $newVerified],
            actor: $request->user(),
        );

        Cache::forget('landing:public_data');

        $label = $newVerified
            ? "Kompetisi \"{$competition->name}\" telah diberi lencana Terverifikasi."
            : "Lencana Terverifikasi pada \"{$competition->name}\" telah dicabut.";

        return back()->with('success', $label);
    }

    /**
     * Perpanjang registration_end & otomatis buka kembali CLOSED -> OPEN (PATCH /admin/competitions/{competition}/extend).
     */
    public function extend(ExtendCompetitionRequest $request, Competition $competition): RedirectResponse
    {
        $oldDeadline = $competition->registration_end?->toIso8601ZuluString();
        $oldStatus = $competition->status->value;
        $newDeadlineUtc = $request->parsedRegistrationEndUtc();

        try {
            $competition->update([
                'registration_end' => $newDeadlineUtc,
                'status' => CompetitionStatus::OPEN,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with(
                'error',
                'Gagal membuka kembali kompetisi karena sudah ada kompetisi OPEN lain dengan nama atau tautan panduan yang sama.'
            );
        }

        $this->auditLogService->record(
            action: 'admin.competition.extended',
            model: $competition,
            oldValues: [
                'registration_end' => $oldDeadline,
                'status' => $oldStatus,
            ],
            newValues: [
                'registration_end' => $newDeadlineUtc->toIso8601ZuluString(),
                'status' => CompetitionStatus::OPEN->value,
            ],
            actor: $request->user(),
        );

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForCompetition($competition->id);

        return back()->with('success', "Batas pendaftaran \"{$competition->name}\" berhasil diperpanjang dan status aktif (OPEN).");
    }

    /**
     * Tutup paksa kompetisi spam/dibatalkan & hentikan pending requests terkait (PATCH /admin/competitions/{competition}/close).
     */
    public function close(Request $request, Competition $competition): RedirectResponse
    {
        if ($competition->status === CompetitionStatus::CLOSED) {
            return back()->with('info', "Kompetisi \"{$competition->name}\" sudah berstatus CLOSED.");
        }

        $oldStatus = $competition->status->value;

        /** @var array{already_closed: bool, affected_user_ids: list<int>} $summary */
        $summary = DB::transaction(function () use ($competition): array {
            /** @var Competition $lockedComp */
            $lockedComp = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();

            if ($lockedComp->status === CompetitionStatus::CLOSED) {
                return ['already_closed' => true, 'affected_user_ids' => []];
            }

            $lockedComp->update([
                'status' => CompetitionStatus::CLOSED,
            ]);

            $teamIds = $lockedComp->teams()->pluck('id');
            $affectedIds = [];

            if ($teamIds->isNotEmpty()) {
                $pendingJoinIds = JoinRequest::query()
                    ->whereIn('team_id', $teamIds)
                    ->where('status', RequestStatus::PENDING->value)
                    ->pluck('user_id')
                    ->all();

                JoinRequest::query()
                    ->whereIn('team_id', $teamIds)
                    ->where('status', RequestStatus::PENDING->value)
                    ->update([
                        'status' => RequestStatus::CANCELLED->value,
                        'cancel_reason' => 'Kompetisi ditutup oleh Admin',
                    ]);

                $pendingInvUsers = Invitation::query()
                    ->whereIn('team_id', $teamIds)
                    ->where('status', RequestStatus::PENDING->value)
                    ->with('team:id,leader_id')
                    ->get(['team_id', 'sender_id', 'receiver_id'])
                    ->flatMap(static fn (Invitation $i): array => [$i->team?->leader_id ?? $i->sender_id, $i->receiver_id])
                    ->all();

                Invitation::query()
                    ->whereIn('team_id', $teamIds)
                    ->where('status', RequestStatus::PENDING->value)
                    ->update(['status' => RequestStatus::EXPIRED->value]);

                $pendingAdvisorUsers = AdvisorRequest::query()
                    ->whereIn('team_id', $teamIds)
                    ->where('status', RequestStatus::PENDING->value)
                    ->with('team:id,leader_id')
                    ->get(['team_id', 'sender_id', 'lecturer_id'])
                    ->flatMap(static fn (AdvisorRequest $r): array => [$r->team?->leader_id ?? $r->sender_id, $r->lecturer_id])
                    ->all();

                AdvisorRequest::query()
                    ->whereIn('team_id', $teamIds)
                    ->where('status', RequestStatus::PENDING->value)
                    ->update(['status' => RequestStatus::EXPIRED->value]);

                $affectedIds = array_values(array_unique(array_map('intval', [
                    ...$pendingJoinIds,
                    ...$pendingInvUsers,
                    ...$pendingAdvisorUsers,
                ])));
            }

            return ['already_closed' => false, 'affected_user_ids' => $affectedIds];
        });

        if ($summary['already_closed']) {
            return back()->with('info', "Kompetisi \"{$competition->name}\" sudah berstatus CLOSED.");
        }

        $this->auditLogService->record(
            action: 'admin.competition.closed',
            model: $competition,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => CompetitionStatus::CLOSED->value],
            actor: $request->user(),
        );

        Cache::forget('landing:public_data');
        RecommendationCacheInvalidator::invalidateForCompetition($competition->id);

        if ($summary['affected_user_ids'] !== []) {
            $this->notificationService->sendMany(
                users: $summary['affected_user_ids'],
                type: 'competition_closed_by_admin',
                title: "Kompetisi {$competition->name} Ditutup Admin",
                message: "Admin telah menutup kompetisi {$competition->name}. Seluruh permintaan rekrutmen/bimbingan yang menunggu otomatis dihentikan.",
                data: [
                    'url' => route('competitions.show', $competition, false),
                    'entity_type' => 'competition',
                    'entity_id' => $competition->id,
                ],
            );
        }

        return back()->with('success', "Kompetisi \"{$competition->name}\" berhasil ditutup (CLOSED).");
    }
}
