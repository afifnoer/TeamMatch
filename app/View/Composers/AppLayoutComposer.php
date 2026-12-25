<?php

namespace App\View\Composers;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\AdvisorRequest;
use App\Models\Invitation;
use App\Models\Message;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AppLayoutComposer
{
    /**
     * Siapkan data notifikasi, badge unread, dan profil untuk layouts/app.blade.php secara efisien.
     */
    public function compose(View $view): void
    {
        /** @var User|null $authUser */
        $authUser = auth()->user();
        $role = $authUser?->role ?? UserRole::STUDENT;

        $profileCompletion = 0;
        if ($authUser !== null && $role === UserRole::STUDENT) {
            $profile = $authUser->relationLoaded('studentProfile')
                ? $authUser->studentProfile
                : $authUser->studentProfile()->first(['id', 'user_id', 'photo', 'profile_completion', 'prodi', 'semester']);

            if ($profile !== null && ! $authUser->relationLoaded('studentProfile')) {
                $authUser->setRelation('studentProfile', $profile);
            }

            $profileCompletion = (int) ($profile?->profile_completion ?? 0);
        }

        $unreadNotificationsCount = $authUser !== null
            ? $authUser->appNotifications()->whereNull('read_at')->count()
            : 0;

        $recentNotifications = $authUser !== null
            ? $authUser->appNotifications()->orderByDesc('created_at')->limit(5)->get()
            : collect();

        $pendingInvitationsBadge = ($authUser !== null && $role === UserRole::STUDENT)
            ? Invitation::query()
                ->where('receiver_id', $authUser->id)
                ->where('status', RequestStatus::PENDING->value)
                ->where(static fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->count()
            : 0;

        $pendingAdvisorRequestsBadge = ($authUser !== null && $role === UserRole::LECTURER)
            ? AdvisorRequest::query()
                ->where('lecturer_id', $authUser->id)
                ->where('status', RequestStatus::PENDING->value)
                ->where('expires_at', '>', now())
                ->count()
            : 0;

        // 1 query SQL JOIN untuk menghitung total pesan belum dibaca lintas seluruh ruang chat user
        $unreadChatBadge = 0;
        if ($authUser !== null && in_array($role, [UserRole::STUDENT, UserRole::LECTURER], true)) {
            $unreadChatBadge = Message::query()
                ->join('conversation_members', static function ($join) use ($authUser): void {
                    $join->on('conversation_members.conversation_id', '=', 'messages.conversation_id')
                        ->where('conversation_members.user_id', '=', $authUser->id);
                })
                ->where('messages.sender_id', '!=', $authUser->id)
                ->where(static function ($query): void {
                    $query->whereNull('conversation_members.last_read_at')
                        ->orWhereColumn('messages.created_at', '>', 'conversation_members.last_read_at');
                })
                ->count();
        }

        $initialTopbarNotifications = $recentNotifications->map(static function ($notif): array {
            $url = is_array($notif->data) && isset($notif->data['url']) && is_string($notif->data['url'])
                ? $notif->data['url']
                : null;

            $safeUrl = ($url !== null
                && str_starts_with($url, '/')
                && ! str_starts_with($url, '//')
                && ! str_starts_with($url, '/\\'))
                ? $url
                : null;

            return [
                'id' => (int) $notif->id,
                'title' => (string) $notif->title,
                'message' => (string) $notif->message,
                'unread' => $notif->read_at === null,
                'url' => $safeUrl,
                'read_url' => Route::has('notifications.read') ? route('notifications.read', $notif) : '#',
                'created_at_human' => DateTimeHelper::formatDateTimeWib($notif->created_at),
            ];
        })->values()->all();

        $view->with([
            'layoutProfileCompletion' => $profileCompletion,
            'layoutUnreadNotificationsCount' => $unreadNotificationsCount,
            'layoutPendingInvitationsBadge' => $pendingInvitationsBadge,
            'layoutPendingAdvisorRequestsBadge' => $pendingAdvisorRequestsBadge,
            'layoutUnreadChatBadge' => $unreadChatBadge,
            'layoutInitialTopbarNotifications' => $initialTopbarNotifications,
        ]);
    }
}
