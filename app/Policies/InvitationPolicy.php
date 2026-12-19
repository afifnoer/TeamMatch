<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;

class InvitationPolicy
{
    /**
     * SR-04: Hanya Ketua Tim pemilik tim yang berhak mengirim undangan.
     */
    public function create(User $user, Team $team): bool
    {
        return $user->isStudent()
            && (int) $team->leader_id === (int) $user->id;
    }

    /**
     * SR-04: Hanya Ketua Tim pemilik tim yang berhak membatalkan undangan terkirim.
     */
    public function cancel(User $user, Invitation $invitation): bool
    {
        $invitation->loadMissing('team');

        return $invitation->team !== null
            && (int) $invitation->team->leader_id === (int) $user->id;
    }

    /**
     * Hanya penerima undangan (receiver_id) yang berhak menerima undangan.
     */
    public function accept(User $user, Invitation $invitation): bool
    {
        return (int) $invitation->receiver_id === (int) $user->id;
    }

    /**
     * Hanya penerima undangan (receiver_id) yang berhak menolak undangan.
     */
    public function reject(User $user, Invitation $invitation): bool
    {
        return (int) $invitation->receiver_id === (int) $user->id;
    }
}
