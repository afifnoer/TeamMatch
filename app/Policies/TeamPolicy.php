<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    /**
     * AUD-18 & SR-02: Hanya ketua atau anggota aktif tim yang boleh melihat halaman internal tim (/teams/{team}).
     */
    public function view(User $user, Team $team): bool
    {
        if ($team->leader_id === $user->id) {
            return true;
        }

        return $team->activeMembers()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * BR-11 & SR-05: Hanya Ketua Tim yang berhak mengelola tim, posisi, anggota, dan rekrutmen.
     */
    public function manage(User $user, Team $team): bool
    {
        return $team->leader_id === $user->id;
    }

    public function update(User $user, Team $team): bool
    {
        return $this->manage($user, $team);
    }

    public function updateStatus(User $user, Team $team): bool
    {
        return $this->manage($user, $team);
    }

    public function delete(User $user, Team $team): bool
    {
        return $this->manage($user, $team);
    }

    /**
     * BR-14 & BR-15: Hanya anggota aktif non-ketua yang dapat melakukan self-leave langsung.
     */
    public function leave(User $user, Team $team): bool
    {
        if ($team->leader_id === $user->id) {
            return false;
        }

        return $team->activeMembers()
            ->where('user_id', $user->id)
            ->exists();
    }
}
