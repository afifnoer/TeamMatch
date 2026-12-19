<?php

namespace App\Policies;

use App\Models\Competition;
use App\Models\User;

class CompetitionPolicy
{
    /**
     * BR-24: Admin dapat mengedit kompetisi mana saja kapan saja;
     * pengunggah (Mahasiswa/Dosen) hanya dapat mengedit miliknya bila belum ada tim terdaftar (teams_count == 0).
     */
    public function update(User $user, Competition $competition): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $competition->created_by === $user->id
            && $competition->teams()->count() === 0;
    }

    /**
     * BR-24: Aturan penghapusan selaras dengan aturan edit.
     */
    public function delete(User $user, Competition $competition): bool
    {
        return $this->update($user, $competition);
    }
}
