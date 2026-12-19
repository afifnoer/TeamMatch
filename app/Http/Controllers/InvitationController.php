<?php

namespace App\Http\Controllers;

use App\Exceptions\RecruitmentException;
use App\Http\Requests\Recruitment\StoreInvitationRequest;
use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;
use App\Services\RecruitmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvitationController extends Controller
{
    public function __construct(
        private readonly RecruitmentService $recruitmentService,
    ) {}

    /**
     * Ketua Tim mengirim undangan ke mahasiswa kandidat (POST /teams/{team}/invitations — SR-04).
     */
    public function store(StoreInvitationRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('create', [Invitation::class, $team]);

        /** @var User $leader */
        $leader = $request->user();
        $validated = $request->validated();

        /** @var User $receiver */
        $receiver = User::query()
            ->with('studentProfile')
            ->findOrFail($validated['receiver_id']);

        try {
            $this->recruitmentService->createInvitation(
                leader: $leader,
                team: $team,
                receiver: $receiver,
                requirementId: isset($validated['team_requirement_id']) ? (int) $validated['team_requirement_id'] : null,
                message: $validated['message'] ?? null,
                expiresInDays: isset($validated['expires_in_days']) ? (int) $validated['expires_in_days'] : null,
            );
        } catch (RecruitmentException $e) {
            return back()->withInput()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'recruitment'])
            ->with('success', "Undangan bergabung berhasil dikirim kepada {$receiver->name}.");
    }

    /**
     * Mahasiswa penerima menyetujui undangan (POST /invitations/{invitation}/accept).
     */
    public function accept(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('accept', $invitation);

        /** @var User $receiver */
        $receiver = $request->user();

        try {
            $member = $this->recruitmentService->acceptInvitation($invitation, $receiver);
        } catch (RecruitmentException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $member->team_id)
            ->with('success', 'Selamat! Kamu resmi bergabung dengan tim dan otomatis masuk ke ruang chat tim.');
    }

    /**
     * Mahasiswa penerima menolak undangan (POST /invitations/{invitation}/reject).
     */
    public function reject(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('reject', $invitation);

        /** @var User $receiver */
        $receiver = $request->user();

        try {
            $this->recruitmentService->rejectInvitation($invitation, $receiver);
        } catch (RecruitmentException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('recruitment.index', ['tab' => 'invitations'])
            ->with('success', 'Undangan telah ditolak.');
    }

    /**
     * Ketua Tim membatalkan undangan PENDING terkirim (POST /invitations/{invitation}/cancel).
     */
    public function cancel(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('cancel', $invitation);

        /** @var User $leader */
        $leader = $request->user();

        try {
            $this->recruitmentService->cancelInvitation($invitation, $leader);
        } catch (RecruitmentException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', ['team' => $invitation->team_id, 'tab' => 'recruitment'])
            ->with('success', 'Undangan berhasil dibatalkan.');
    }
}
