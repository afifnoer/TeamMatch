<?php

namespace App\Http\Controllers;

use App\Exceptions\AdvisorException;
use App\Http\Requests\Advisor\RejectAdvisorRequest;
use App\Http\Requests\Advisor\ResignAdvisorRequest;
use App\Http\Requests\Advisor\StoreAdvisorRequest;
use App\Models\AdvisorRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\AdvisorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdvisorRequestController extends Controller
{
    public function __construct(
        private readonly AdvisorService $advisorService,
    ) {}

    /**
     * Ketua Tim mengirim pengajuan Dosen Pembimbing (POST /teams/{team}/advisor-requests).
     */
    public function store(StoreAdvisorRequest $request, Team $team): RedirectResponse
    {
        /** @var User $leader */
        $leader = $request->user();
        $validated = $request->validated();

        /** @var User $lecturer */
        $lecturer = User::query()->findOrFail((int) $validated['lecturer_id']);

        try {
            $this->advisorService->createRequest(
                leader: $leader,
                team: $team,
                lecturer: $lecturer,
                message: (string) $validated['message'],
                expiresInDays: isset($validated['expires_in_days']) ? (int) $validated['expires_in_days'] : null,
            );
        } catch (AdvisorException $e) {
            return back()->withInput()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'advisor'])
            ->with('success', "Pengajuan pembimbingan kepada {$lecturer->name} berhasil dikirim.");
    }

    /**
     * Ketua Tim membatalkan pengajuan pembimbingan PENDING (POST /advisor-requests/{advisorRequest}/cancel).
     */
    public function cancel(Request $request, AdvisorRequest $advisorRequest): RedirectResponse
    {
        Gate::authorize('cancel', $advisorRequest);

        /** @var User $leader */
        $leader = $request->user();

        try {
            $this->advisorService->cancelRequest($advisorRequest, $leader);
        } catch (AdvisorException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', ['team' => $advisorRequest->team_id, 'tab' => 'advisor'])
            ->with('success', 'Pengajuan Dosen Pembimbing berhasil dibatalkan.');
    }

    /**
     * Ketua Tim melepas Dosen Pembimbing aktif saat kompetisi OPEN (DELETE /teams/{team}/advisor).
     */
    public function detachByLeader(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('detach', [AdvisorRequest::class, $team]);

        /** @var User $leader */
        $leader = $request->user();

        try {
            $this->advisorService->detachByLeader($team, $leader);
        } catch (AdvisorException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'advisor'])
            ->with('success', 'Dosen Pembimbing telah dilepas dari tim dan ruang chat tim.');
    }

    /**
     * Dosen menerima pengajuan pembimbingan (POST /advisor-requests/{advisorRequest}/accept).
     */
    public function accept(Request $request, AdvisorRequest $advisorRequest): RedirectResponse
    {
        Gate::authorize('accept', $advisorRequest);

        /** @var User $lecturer */
        $lecturer = $request->user();

        try {
            $team = $this->advisorService->acceptRequest($advisorRequest, $lecturer);
        } catch (AdvisorException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('lecturer.requests.index')
            ->with('success', "Anda resmi menjadi Dosen Pembimbing {$team->name} dan otomatis tergabung ke ruang chat tim.");
    }

    /**
     * Dosen menolak pengajuan pembimbingan (POST /advisor-requests/{advisorRequest}/reject).
     */
    public function reject(RejectAdvisorRequest $request, AdvisorRequest $advisorRequest): RedirectResponse
    {
        /** @var User $lecturer */
        $lecturer = $request->user();
        $reason = $request->validated('rejection_reason');

        try {
            $this->advisorService->rejectRequest(
                request: $advisorRequest,
                lecturer: $lecturer,
                reason: is_string($reason) ? $reason : null,
            );
        } catch (AdvisorException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('lecturer.requests.index')
            ->with('success', 'Pengajuan pembimbingan telah ditolak.');
    }

    /**
     * Dosen mundur dari pembimbingan tim (POST /lecturer/teams/{team}/resign).
     */
    public function resignByLecturer(ResignAdvisorRequest $request, Team $team): RedirectResponse
    {
        /** @var User $lecturer */
        $lecturer = $request->user();
        $reason = $request->validated('reason');

        try {
            $this->advisorService->resignByLecturer(
                team: $team,
                lecturer: $lecturer,
                reason: is_string($reason) ? $reason : null,
            );
        } catch (AdvisorException $e) {
            return back()->withInput()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('lecturer.teams.index')
            ->with('success', "Anda telah mundur dari pembimbingan tim {$team->name}.");
    }
}
