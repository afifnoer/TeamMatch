<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    /**
     * AC-12.1: Pengguna hanya boleh melihat notifikasi miliknya sendiri.
     */
    public function view(User $user, Notification $notification): bool
    {
        return (int) $notification->user_id === (int) $user->id;
    }

    /**
     * AC-12.1: Pengguna hanya boleh menandai dibaca notifikasi miliknya sendiri.
     */
    public function update(User $user, Notification $notification): bool
    {
        return (int) $notification->user_id === (int) $user->id;
    }
}
