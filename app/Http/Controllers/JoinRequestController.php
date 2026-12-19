<?php

namespace App\Http\Controllers;

use App\Exceptions\RecruitmentException;
use App\Http\Requests\Recruitment\StoreJoinRequest;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\RecruitmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JoinRequestController extends Controller
{
    public function __construct(
        private readonly RecruitmentService $recruitmentService,
    ) {}

    /**
     * Mahasiswa mengirim lamaran gabung ke tim (POST /teams/{team}/join-requests).
     */
    public function store(StoreJoinRequest $request, Team $team): RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();
        $validated = $request->validated();

        try {
            $this->recruitmentService->createJoinRequest(
                student: $student,
                team: $team,
                requirementId: isset($validated['team_requirement_id']) ? (int) $validated['team_requirement_id'] : null,
                message: $validated['message'] ?? null,
            );
        } catch (RecruitmentException $e) {
            return back()->withInput()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('recruitment.index', ['tab' => 'applications'])
            ->with('success', "Permintaan gabung ke {$team->name} berhasil dikirim! Menunggu persetujuan Ketua Tim.");
    }

    /**
     * Ketua Tim menerima lamaran (POST /join-requests/{joinRequest}/accept).
     */
    public function accept(Request $request, JoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('accept', $joinRequest);

        /** @var User $leader */
        $leader = $request->user();

        try {
            $member = $this->recruitmentService->acceptJoinRequest($joinRequest, $leader);
        } catch (RecruitmentException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        $member->loadMissing('user:id,name');
        $memberName = $member->user?->name ?? 'Anggota baru';

        return redirect()
            ->route('teams.show', ['team' => $joinRequest->team_id, 'tab' => 'recruitment'])
            ->with('success', "{$memberName} resmi diterima ke dalam tim dan otomatis masuk ke ruang chat tim.");
    }

    /**
     * Ketua Tim menolak lamaran (POST /join-requests/{joinRequest}/reject).
     */
    public function reject(Request $request, JoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('reject', $joinRequest);

        /** @var User $leader */
        $leader = $request->user();

        try {
            $this->recruitmentService->rejectJoinRequest($joinRequest, $leader);
        } catch (RecruitmentException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('teams.show', ['team' => $joinRequest->team_id, 'tab' => 'recruitment'])
            ->with('success', 'Permintaan gabung telah ditolak.');
    }

    /**
     * Pemohon membatalkan lamaran PENDING miliknya (POST /join-requests/{joinRequest}/cancel).
     */
    public function cancel(Request $request, JoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('cancel', $joinRequest);

        /** @var User $student */
        $student = $request->user();

        try {
            $this->recruitmentService->cancelJoinRequest($joinRequest, $student);
        } catch (RecruitmentException $e) {
            return back()->with($e->flashType, $e->getMessage());
        }

        return redirect()
            ->route('recruitment.index', ['tab' => 'applications'])
            ->with('success', 'Permintaan gabung berhasil dibatalkan.');
    }
}
