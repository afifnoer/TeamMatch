<?php

namespace App\Events;

use App\Models\Notification;
use App\Support\DateTimeHelper;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Notification $notification,
        public int $unreadCount,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->notification->user_id}"),
        ];
    }

    /**
     * Payload standar sesuai ROUTES_CONTRACT §4.4.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $url = is_array($this->notification->data) && isset($this->notification->data['url'])
            ? (string) $this->notification->data['url']
            : null;

        return [
            'id' => $this->notification->id,
            'type' => $this->notification->type,
            'title' => $this->notification->title,
            'message' => $this->notification->message,
            'url' => $url,
            'unread_count' => $this->unreadCount,
            'created_at_human' => $this->notification->created_at
                ? DateTimeHelper::formatDateTimeWib($this->notification->created_at)
                : '',
        ];
    }
}
