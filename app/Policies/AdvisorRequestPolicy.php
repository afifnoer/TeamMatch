<?php

namespace App\Policies;

use App\Models\AdvisorRequest;
use App\Models\Team;
use App\Models\User;

class AdvisorRequestPolicy
{
    /**
     * Hanya Ketua Tim pemilik tim yang boleh mengajukan Dosen Pembimbing.
     */
    public function create(User $user, Team $team): bool
    {
        return $user->isStudent()
            && (int) $team->leader_id === (int) $user->id;
    }

    /**
     * Hanya Ketua Tim pemilik pengajuan yang boleh membatalkan pengajuan PENDING.
     */
    public function cancel(User $user, AdvisorRequest $advisorRequest): bool
    {
        $advisorRequest->loadMissing('team');

        return $user->isStudent()
            && $advisorRequest->team !== null
            && (int) $advisorRequest->team->leader_id === (int) $user->id;
    }

    /**
     * Hanya Ketua Tim yang boleh melepas Dosen Pembimbing aktif timnya.
     */
    public function detach(User $user, Team $team): bool
    {
        return $user->isStudent()
            && (int) $team->leader_id === (int) $user->id;
    }

    /**
     * Hanya dosen tujuan (lecturer_id) yang boleh menerima pengajuan pembimbingan.
     */
    public function accept(User $user, AdvisorRequest $advisorRequest): bool
    {
        return $user->isLecturer()
            && (int) $advisorRequest->lecturer_id === (int) $user->id;
    }

    /**
     * Hanya dosen tujuan (lecturer_id) yang boleh menolak pengajuan pembimbingan.
     */
    public function reject(User $user, AdvisorRequest $advisorRequest): bool
    {
        return $user->isLecturer()
            && (int) $advisorRequest->lecturer_id === (int) $user->id;
    }

    /**
     * Hanya Dosen Pembimbing aktif tim (team.advisor_id) yang boleh mundur dari pembimbingan.
     */
    public function resign(User $user, Team $team): bool
    {
        return $user->isLecturer()
            && $team->advisor_id !== null
            && (int) $team->advisor_id === (int) $user->id;
    }
}
