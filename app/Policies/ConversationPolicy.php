<?php

namespace App\Policies;

use App\Enums\TeamStatus;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\User;

class ConversationPolicy
{
    /**
     * AC-11.1 & SR-02: Hanya peserta yang terdaftar di conversation_members (anggota aktif & dosen pembimbing).
     * Non-anggota dan Admin ditolak 403.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        if (! $user->is_active || $user->isAdmin()) {
            return false;
        }

        return ConversationMember::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * AC-11.2: Peserta tetap dapat mengirim pesan saat kompetisi CLOSED,
     * namun diblokir (mode read-only) apabila tim sudah berstatus COMPLETED.
     */
    public function sendMessage(User $user, Conversation $conversation): bool
    {
        if (! $this->view($user, $conversation)) {
            return false;
        }

        $conversation->loadMissing('team');

        return $conversation->team !== null
            && $conversation->team->status !== TeamStatus::COMPLETED;
    }
}
