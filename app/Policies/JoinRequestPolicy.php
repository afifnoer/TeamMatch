<?php

namespace App\Policies;

use App\Models\JoinRequest;
use App\Models\User;

class JoinRequestPolicy
{
    /**
     * Hanya pemohon yang dapat membatalkan lamaran miliknya sendiri.
     */
    public function cancel(User $user, JoinRequest $joinRequest): bool
    {
        return (int) $joinRequest->user_id === (int) $user->id;
    }

    /**
     * SR-05 & BR-11: Hanya Ketua Tim pemilik team_id yang dapat menerima lamaran.
     */
    public function accept(User $user, JoinRequest $joinRequest): bool
    {
        $joinRequest->loadMissing('team');

        return $joinRequest->team !== null
            && (int) $joinRequest->team->leader_id === (int) $user->id;
    }

    /**
     * SR-05 & BR-11: Hanya Ketua Tim pemilik team_id yang dapat menolak lamaran.
     */
    public function reject(User $user, JoinRequest $joinRequest): bool
    {
        $joinRequest->loadMissing('team');

        return $joinRequest->team !== null
            && (int) $joinRequest->team->leader_id === (int) $user->id;
    }
}
