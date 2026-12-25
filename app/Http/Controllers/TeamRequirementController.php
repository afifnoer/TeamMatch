<?php

namespace App\Http\Controllers;

use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamStatus;
use App\Http\Requests\Team\StoreTeamRequirementRequest;
use App\Http\Requests\Team\UpdateTeamRequirementRequest;
use App\Models\Team;
use App\Models\TeamRequirement;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamRequirementController extends Controller
{
    /**
     * Tambah posisi kebutuhan tim (mis. Frontend/Backend + kuota + skill).
     * Policy: Hanya Ketua Tim (BR-11, SR-05), validasi SUM(quota) <= max_members - 1 (DEC-13).
     */
    public function store(StoreTeamRequirementRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $team->load('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat diubah posisinya.');
        }

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            return back()->with('error', 'Pendaftaran kompetisi ini sudah ditutup; posisi kebutuhan tim tidak dapat ditambah.');
        }

        $validated = $request->validated();

        $errorMessage = DB::transaction(function () use ($team, $validated): ?string {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $existingQuota = (int) $lockedTeam->requirements()->sum('quota');
            $newQuota = (int) $validated['quota'];
            $maxAllowedQuota = max(0, $lockedTeam->max_members - 1);

            if (($existingQuota + $newQuota) > $maxAllowedQuota) {
                $remainingSlot = max(0, $maxAllowedQuota - $existingQuota);

                return "Total kuota posisi melebihi batas anggota non-ketua (tersisa {$remainingSlot} slot dari maksimal {$maxAllowedQuota} slot).";
            }

            $requirement = TeamRequirement::query()->create([
                'team_id' => $lockedTeam->id,
                'role_name' => $validated['role_name'],
                'description' => $validated['description'] ?? null,
                'quota' => $newQuota,
            ]);

            $skillIds = array_map('intval', $validated['skill_ids'] ?? []);
            if ($skillIds !== []) {
                $requirement->skills()->sync($skillIds);
            }

            return null;
        });

        if ($errorMessage !== null) {
            return back()->withInput()->with('error', $errorMessage);
        }

        RecommendationCacheInvalidator::invalidateForTeam($team);

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'settings'])
            ->with('success', 'Posisi kebutuhan tim berhasil ditambahkan.');
    }

    /**
     * Edit posisi kebutuhan tim & skill-nya.
     * Menegakkan AUD-11 (kuota >= jumlah anggota aktif pengisi) & DEC-13 (total kuota <= max_members - 1).
     */
    public function update(UpdateTeamRequirementRequest $request, Team $team, TeamRequirement $requirement): RedirectResponse
    {
        if ($requirement->team_id !== $team->id) {
            abort(404);
        }

        Gate::authorize('manage', $team);

        $team->load('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat diubah posisinya.');
        }

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            return back()->with('error', 'Pendaftaran kompetisi ini sudah ditutup; posisi kebutuhan tim tidak dapat diubah.');
        }

        $validated = $request->validated();

        $errorMessage = DB::transaction(function () use ($team, $requirement, $validated): ?string {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            /** @var TeamRequirement $lockedRequirement */
            $lockedRequirement = $lockedTeam->requirements()->whereKey($requirement->id)->firstOrFail();

            $newQuota = (int) $validated['quota'];
            $filledCount = $lockedRequirement->activeMembers()->count();

            if ($newQuota < $filledCount) {
                return "Kuota posisi tidak boleh lebih kecil dari jumlah anggota aktif yang mengisi posisi ini ({$filledCount} orang).";
            }

            $otherQuota = (int) $lockedTeam->requirements()
                ->whereKeyNot($lockedRequirement->id)
                ->sum('quota');
            $maxAllowedQuota = max(0, $lockedTeam->max_members - 1);

            if (($otherQuota + $newQuota) > $maxAllowedQuota) {
                $maxForThisRequirement = max(0, $maxAllowedQuota - $otherQuota);

                return "Total kuota seluruh posisi melebihi batas anggota non-ketua (maksimal {$maxForThisRequirement} untuk posisi ini).";
            }

            $lockedRequirement->update([
                'role_name' => $validated['role_name'],
                'description' => $validated['description'] ?? null,
                'quota' => $newQuota,
            ]);

            $skillIds = array_map('intval', $validated['skill_ids'] ?? []);
            $lockedRequirement->skills()->sync($skillIds);

            return null;
        });

        if ($errorMessage !== null) {
            return back()->withInput()->with('error', $errorMessage);
        }

        RecommendationCacheInvalidator::invalidateForTeam($team);

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'settings'])
            ->with('success', 'Posisi kebutuhan tim berhasil diperbarui.');
    }

    /**
     * Hapus posisi kebutuhan tim (Policy: Hanya Ketua Tim).
     * AUD-11: Lindungi posisi yang masih diisi oleh anggota aktif agar data posisi anggota tetap konsisten.
     */
    public function destroy(Team $team, TeamRequirement $requirement): RedirectResponse
    {
        if ($requirement->team_id !== $team->id) {
            abort(404);
        }

        Gate::authorize('manage', $team);

        $team->load('competition');

        if ($team->status === TeamStatus::COMPLETED) {
            return back()->with('error', 'Tim yang sudah ditandai selesai tidak dapat diubah posisinya.');
        }

        if ($team->competition->status !== CompetitionStatus::OPEN) {
            return back()->with('error', 'Pendaftaran kompetisi ini sudah ditutup; posisi kebutuhan tim tidak dapat dihapus.');
        }

        $blockedMessage = DB::transaction(function () use ($team, $requirement): ?string {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            /** @var TeamRequirement $lockedRequirement */
            $lockedRequirement = $lockedTeam->requirements()->whereKey($requirement->id)->firstOrFail();

            $filledCount = $lockedRequirement->activeMembers()->count();

            if ($filledCount > 0) {
                return "Posisi \"{$lockedRequirement->role_name}\" masih diisi oleh {$filledCount} anggota aktif sehingga tidak dapat dihapus.";
            }

            $hasPendingJoin = $lockedTeam->joinRequests()
                ->where('team_requirement_id', $lockedRequirement->id)
                ->where('status', RequestStatus::PENDING->value)
                ->exists();

            $hasPendingInvitation = $lockedTeam->invitations()
                ->where('team_requirement_id', $lockedRequirement->id)
                ->where('status', RequestStatus::PENDING->value)
                ->where(static fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->exists();

            if ($hasPendingJoin || $hasPendingInvitation) {
                return "Posisi \"{$lockedRequirement->role_name}\" masih memiliki permintaan gabung atau undangan yang menunggu respons. Selesaikan atau batalkan permintaan tersebut terlebih dahulu sebelum menghapus posisi.";
            }

            $lockedRequirement->delete();

            return null;
        });

        if ($blockedMessage !== null) {
            return back()->with('warning', $blockedMessage);
        }

        RecommendationCacheInvalidator::invalidateForTeam($team);

        return redirect()
            ->route('teams.show', ['team' => $team, 'tab' => 'settings'])
            ->with('success', 'Posisi kebutuhan tim berhasil dihapus.');
    }
}
