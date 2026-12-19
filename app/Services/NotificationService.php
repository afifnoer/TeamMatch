<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Simpan notifikasi ke tabel kustom `notifications` sesuai kontrak DEC-20.
     *
     * @param  array<string, mixed>  $data
     */
    public function send(
        User|int $user,
        string $type,
        string $title,
        string $message,
        array $data = [],
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        $normalizedData = $data === [] ? null : array_filter([
            'url' => isset($data['url']) ? (string) $data['url'] : null,
            'entity_type' => isset($data['entity_type']) ? (string) $data['entity_type'] : null,
            'entity_id' => isset($data['entity_id']) ? (int) $data['entity_id'] : null,
            ...$data,
        ], static fn (mixed $value): bool => $value !== null);

        $notification = Notification::query()->create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $normalizedData,
            'created_at' => now(),
        ]);

        $unreadCount = Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        try {
            event(new NotificationCreated($notification, $unreadCount));
        } catch (BroadcastException $e) {
            Log::warning('Notification broadcast skipped: '.$e->getMessage());
        }

        return $notification;
    }

    /**
     * Kirim notifikasi ke banyak pengguna sekaligus (sinkron atau via queue job).
     *
     * @param  iterable<User|int>  $users
     * @param  array<string, mixed>  $data
     */
    public function sendMany(
        iterable $users,
        string $type,
        string $title,
        string $message,
        array $data = [],
        bool $async = false,
    ): void {
        $userIds = [];

        foreach ($users as $user) {
            $id = $user instanceof User ? $user->id : (int) $user;
            if ($id > 0) {
                $userIds[$id] = $id;
            }
        }

        if ($userIds === []) {
            return;
        }

        $uniqueIds = array_values($userIds);

        if ($async) {
            SendNotificationJob::dispatch($uniqueIds, $type, $title, $message, $data);

            return;
        }

        foreach ($uniqueIds as $userId) {
            $this->send($userId, $type, $title, $message, $data);
        }
    }
}
