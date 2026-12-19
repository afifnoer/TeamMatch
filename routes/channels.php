<?php

use App\Models\ConversationMember;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels (Fase 9 — TASK-046, SR-02)
|--------------------------------------------------------------------------
*/

Broadcast::channel('conversation.{conversationId}', function (User $user, int $conversationId): bool {
    if (! $user->is_active) {
        return false;
    }

    return ConversationMember::query()
        ->where('conversation_id', $conversationId)
        ->where('user_id', $user->id)
        ->exists();
});

Broadcast::channel('user.{userId}', function (User $user, int $userId): bool {
    return $user->is_active && (int) $user->id === (int) $userId;
});
